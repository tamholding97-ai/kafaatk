<?php

namespace App\Http\Controllers\Central\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\AuditLog;
use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use App\Models\Central\Plan;
use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use App\Services\Billing\SubscriptionManager;
use App\Services\Tenancy\TenantImpersonator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The operator panel: kafaatk.com/admin.
 *
 * Reads the CENTRAL database only. It reports on tenants - who they are, what
 * they pay, whether provisioning worked - and never reads a tenant's employee,
 * attendance or payroll data. The single exception is impersonation, which is
 * explicit, token-based, time-limited and audited.
 *
 * Every state-changing action writes an audit entry naming the operator.
 */
class TenantAdminController extends Controller
{
    public function __construct(
        private readonly SubscriptionManager $subscriptions,
        private readonly TenantImpersonator $impersonator,
    ) {}

    /**
     * Fleet overview: provisioning health and revenue.
     */
    public function dashboard(): JsonResponse
    {
        $byStatus = Tenant::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')->pluck('total', 'status');

        $provisioning = Tenant::query()
            ->select('provisioning_status', DB::raw('count(*) as total'))
            ->groupBy('provisioning_status')->pluck('total', 'provisioning_status');

        // Revenue is grouped by currency, never summed across them - tenants
        // do not share a currency and a single total would be meaningless.
        $revenue = Payment::query()
            ->where('status', 'succeeded')
            ->select('currency', DB::raw('sum(amount) as total'), DB::raw('count(*) as payments'))
            ->groupBy('currency')->get();

        $mrr = Subscription::query()
            ->where('subscriptions.status', Subscription::STATUS_ACTIVE)
            ->join('plans', 'plans.id', '=', 'subscriptions.plan_id')
            ->select('plans.currency', DB::raw('sum(plans.price) as total'))
            ->groupBy('plans.currency')->get();

        return response()->json([
            'tenants' => [
                'total' => Tenant::count(),
                'by_status' => $byStatus,
                'by_provisioning' => $provisioning,
            ],
            'revenue_collected' => $revenue,
            'mrr' => $mrr,
            'outstanding_invoices' => Invoice::where('status', 'open')->count(),
            // Operational health: a failed provisioning job is otherwise
            // invisible until a customer complains.
            'failed_jobs' => DB::connection('central')->table('failed_jobs')->count(),
            'failed_provisioning' => Tenant::where('provisioning_status', 'failed')
                ->pluck('id'),
        ]);
    }

    /**
     * Tenant list with search and status filtering.
     */
    public function index(Request $request): JsonResponse
    {
        $tenants = Tenant::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(fn ($w) => $w->where('id', 'like', $term)->orWhere('name', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('provisioning_status'),
                fn ($q) => $q->where('provisioning_status', $request->string('provisioning_status')))
            ->orderBy('id')
            ->paginate(25);

        return response()->json($tenants);
    }

    public function show(string $tenantId): JsonResponse
    {
        $tenant = Tenant::findOrFail($tenantId);
        $subscription = $this->subscriptions->activeFor($tenant);

        return response()->json([
            'tenant' => $tenant,
            'domains' => $tenant->domains()->pluck('domain'),
            'subscription' => $subscription?->load('plan'),
            'invoices' => Invoice::where('tenant_id', $tenantId)->latest('id')->limit(20)->get(),
            'recent_activity' => AuditLog::where('tenant_id', $tenantId)
                ->latest('id')->limit(20)->get(),
        ]);
    }

    public function changePlan(Request $request, string $tenantId): JsonResponse
    {
        $request->validate(['plan_id' => ['required', 'integer', 'exists:central.plans,id']]);

        $tenant = Tenant::findOrFail($tenantId);
        $subscription = $this->subscriptions->activeFor($tenant);

        if (! $subscription) {
            return response()->json(['message' => 'Tenant has no subscription to change.'], 422);
        }

        $from = $subscription->plan;
        $to = Plan::findOrFail($request->integer('plan_id'));

        $subscription->forceFill(['plan_id' => $to->id])->save();

        AuditLog::record('subscription.plan_changed', [
            'tenant_id' => $tenantId,
            'target_type' => Subscription::class,
            'target_id' => (string) $subscription->id,
            'before' => ['plan' => $from?->slug, 'price' => $from?->price],
            'after' => ['plan' => $to->slug, 'price' => $to->price],
        ]);

        // NOTE: no proration or immediate charge here. Money movement belongs
        // to the gateway adapter, and changing what a customer is billed is
        // not something an operator panel should do implicitly.
        return response()->json([
            'message' => "Plan changed to {$to->name}. Billing applies from the next cycle.",
            'subscription' => $subscription->fresh()->load('plan'),
        ]);
    }

    /**
     * Manually extend a tenant's period - goodwill, support credit, or a
     * payment settled out of band.
     */
    public function extend(Request $request, string $tenantId): JsonResponse
    {
        $request->validate([
            'days' => ['required', 'integer', 'min:1', 'max:365'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $tenant = Tenant::findOrFail($tenantId);
        $subscription = $this->subscriptions->activeFor($tenant);

        if (! $subscription) {
            return response()->json(['message' => 'Tenant has no subscription to extend.'], 422);
        }

        $days = $request->integer('days');
        $before = $subscription->current_period_end;

        $subscription->forceFill([
            'current_period_end' => ($before?->isFuture() ? $before : now())->addDays($days),
            'status' => Subscription::STATUS_ACTIVE,
            'grace_ends_at' => null,
            'suspended_at' => null,
            'suspension_reason' => null,
        ])->save();

        $tenant->forceFill(['status' => Tenant::STATUS_ACTIVE])->save();

        AuditLog::record('subscription.extended', [
            'tenant_id' => $tenantId,
            'target_type' => Subscription::class,
            'target_id' => (string) $subscription->id,
            'description' => $request->string('reason'),
            'before' => ['period_end' => $before?->toIso8601String()],
            'after' => ['period_end' => $subscription->current_period_end?->toIso8601String()],
        ]);

        return response()->json([
            'message' => "Extended by {$days} day(s).",
            'subscription' => $subscription->fresh(),
        ]);
    }

    public function suspend(Request $request, string $tenantId): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $tenant = Tenant::findOrFail($tenantId);
        $subscription = $this->subscriptions->activeFor($tenant);

        if (! $subscription) {
            return response()->json(['message' => 'Tenant has no subscription.'], 422);
        }

        $this->subscriptions->suspend($subscription, $request->string('reason'));

        return response()->json([
            'message' => 'Tenant suspended. Data retained; reads still work, writes are blocked.',
        ]);
    }

    public function reactivate(string $tenantId): JsonResponse
    {
        $tenant = Tenant::findOrFail($tenantId);
        $subscription = $this->subscriptions->activeFor($tenant);

        if (! $subscription) {
            return response()->json(['message' => 'Tenant has no subscription.'], 422);
        }

        $this->subscriptions->reactivate($subscription);

        return response()->json(['message' => 'Tenant reactivated.']);
    }

    /**
     * Enter a tenant as one of its users, for support. Audited before the
     * token is issued - see TenantImpersonator.
     */
    public function impersonate(Request $request, string $tenantId): JsonResponse
    {
        $request->validate([
            'user_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $tenant = Tenant::findOrFail($tenantId);

        try {
            $url = $this->impersonator->start(
                Auth::guard('super_admin')->user(),
                $tenant,
                $request->integer('user_id'),
                $request->string('reason'),
            );
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Single-use link, valid briefly. This access is logged.',
            'url' => $url,
        ]);
    }

    /**
     * Failed jobs, including provisioning failures.
     */
    public function failedJobs(): JsonResponse
    {
        return response()->json(
            DB::connection('central')->table('failed_jobs')
                ->select('id', 'uuid', 'queue', 'failed_at')
                ->selectRaw('LEFT(exception, 500) as exception_head')
                ->orderByDesc('id')->limit(50)->get()
        );
    }
}
