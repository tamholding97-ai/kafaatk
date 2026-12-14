<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Http\Requests\Central\TenantSignupRequest;
use App\Models\Central\Plan;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use App\Services\Billing\Gateways\StripeGateway;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Public tenant signup. CENTRAL domain only.
 *
 * Creating the Tenant row fires stancl's TenantCreated pipeline, which creates
 * the database and builds it from the generated baseline
 * (App\Jobs\Tenancy\BuildTenantDatabase).
 */
class TenantSignupController extends Controller
{
    public function store(TenantSignupRequest $request): JsonResponse
    {
        $data = $request->validated();
        $subdomain = $data['subdomain'];

        try {
            /*
             * Deliberately NOT wrapped in a database transaction.
             *
             * Creating the Tenant fires stancl's TenantCreated pipeline, which
             * issues `CREATE DATABASE`. DDL causes an IMPLICIT COMMIT in MySQL,
             * so an enclosing transaction is silently ended mid-flight and the
             * later commit fails with "There is no active transaction" - the
             * tenant is fully built while the caller is told signup failed.
             *
             * Consistency is maintained forwards instead: if the domain cannot
             * be mapped, the tenant is marked failed rather than left looking
             * healthy but unreachable.
             */
            $tenant = (function () use ($data, $subdomain) {
                $tenant = Tenant::create([
                    'id' => $subdomain,
                    'name' => $data['company_name'],
                    'timezone' => $data['timezone'] ?? 'UTC',
                    'currency' => $data['currency'] ?? 'SAR',
                    'status' => Tenant::STATUS_PENDING,

                    // Consumed by BuildTenantDatabase, then discarded - never
                    // persisted to the tenants table.
                    'admin_name' => $data['admin_name'],
                    'admin_email' => $data['admin_email'],
                    'admin_password' => $data['admin_password'],
                    'phone' => $data['phone'] ?? null,
                ]);

                try {
                    $tenant->domains()->create([
                        'domain' => $subdomain.'.'.config('tenancy_domains.root'),
                    ]);
                } catch (Throwable $e) {
                    // A tenant with no domain is unreachable. Mark it rather
                    // than leave a healthy-looking row nobody can log into.
                    $tenant->forceFill(['provisioning_status' => 'failed'])->save();

                    throw $e;
                }

                return $tenant;
            })();
        } catch (Throwable $e) {
            Log::error('Tenant signup failed', [
                'subdomain' => $subdomain,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'We could not create your workspace. Please try again.',
            ], 500);
        }

        $tenant->refresh();

        $this->publishRoutes($tenant);
        $subscription = $this->startTrial($tenant, $data['plan'] ?? null);

        // Provisioning runs synchronously in the pipeline, so its outcome is
        // known here. A half-built tenant is reported rather than presented as
        // ready - the database is deliberately left in place for inspection
        // (see TenantProvisioner).
        if ($tenant->provisioning_status !== 'completed') {
            return response()->json([
                'message' => 'Your workspace is still being prepared. We will email you when it is ready.',
                'subdomain' => $subdomain,
                'provisioning_status' => $tenant->provisioning_status,
            ], 202);
        }

        return response()->json([
            'message' => 'Workspace created.',
            'subdomain' => $subdomain,
            'url' => 'https://'.$tenant->primaryDomain(),
            'admin_email' => $data['admin_email'],
            'plan' => $subscription?->plan?->slug,

            /*
             * Step 3 of signup. Null when there is nothing to pay for, or when
             * no gateway can currently take a payment - the caller then goes
             * straight to the workspace, because billing being unavailable must
             * never block someone from reaching a workspace that has already
             * been built for them.
             */
            'checkout_url' => $subscription && app(StripeGateway::class)->isConfigured()
                ? route('central.checkout', ['tenant' => $tenant->id])
                : null,
        ], 201);
    }

    /**
     * Publish the new workspace's hostname to the reverse proxy.
     *
     * Must run AFTER the domain row exists, which is why it lives here and not
     * in BuildTenantDatabase: that job runs inside Tenant::create(), before the
     * caller has attached a domain, so a sync from there produces a router set
     * that silently omits the tenant that triggered it. The observable symptom
     * was a workspace that provisioned perfectly and then failed its TLS
     * handshake, because Traefik had no router for the host and therefore never
     * requested a certificate.
     *
     * Best-effort: the workspace and its data are fine either way, and the
     * hourly `tenants:sync-routes` reconciler repairs a miss. Failing the
     * signup here would discard a database we have already built.
     */
    private function publishRoutes(Tenant $tenant): void
    {
        try {
            Artisan::call('tenants:sync-routes');
        } catch (Throwable $e) {
            Log::warning('Tenant created but route publishing failed', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Place a brand-new workspace on a trial of the default plan.
     *
     * Deliberately best-effort. A missing plan, or any failure inside the
     * billing tables, must NOT fail a signup that has already created and
     * populated a database: the customer's workspace exists and is theirs, and
     * a subscription row is our bookkeeping. An operator can assign a plan from
     * the panel, and the warning is logged so the gap is visible rather than
     * silent.
     */
    private function startTrial(Tenant $tenant, ?string $planSlug): ?Subscription
    {
        try {
            // The plan chosen on step 2 of signup. Falls back to the configured
            // default so the API stays usable without one. Already validated
            // against active+public plans by TenantSignupRequest; re-filtered
            // here because the fallback slug comes from config, not the request.
            $plan = Plan::where('slug', $planSlug ?: config('billing.default_plan'))
                ->where('is_active', true)
                ->first();

            if (! $plan) {
                Log::warning('Signup created a tenant with no subscription: plan missing', [
                    'tenant_id' => $tenant->id,
                    'requested_plan' => $planSlug,
                    'default_plan' => config('billing.default_plan'),
                ]);

                return null;
            }

            return app(SubscriptionManager::class)->startTrial($tenant, $plan);
        } catch (Throwable $e) {
            Log::warning('Signup could not start a trial', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Availability check for the signup form, so a user learns the address is
     * taken while typing rather than on submit.
     */
    public function checkSubdomain(string $subdomain): JsonResponse
    {
        $subdomain = strtolower(trim($subdomain));

        $validator = validator(
            ['subdomain' => $subdomain],
            ['subdomain' => [new \App\Rules\AvailableSubdomain]]
        );

        if ($validator->fails()) {
            return response()->json([
                'available' => false,
                'reason' => $validator->errors()->first('subdomain'),
            ]);
        }

        if (Tenant::whereKey($subdomain)->exists()) {
            return response()->json([
                'available' => false,
                'reason' => 'That workspace address is already taken.',
            ]);
        }

        return response()->json([
            'available' => true,
            'url' => $subdomain.'.'.config('tenancy_domains.root'),
        ]);
    }
}
