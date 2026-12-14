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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Throwable;

/**
 * The operator panel's HTML surface.
 *
 * Reads the CENTRAL database only. It reports on tenants - who they are, what
 * they pay, whether provisioning worked - and never renders a tenant's
 * employee, attendance or payroll data. The single exception is impersonation,
 * which is explicit, single-use, time-limited and audited.
 *
 * The JSON API in TenantAdminController stays as-is for scripting and for the
 * verification suite; this is the same capability with a UI on it.
 */
class AdminUiController extends Controller
{
    public function __construct(
        private readonly SubscriptionManager $subscriptions,
        private readonly TenantImpersonator $impersonator,
    ) {}

    public function dashboard()
    {
        $subsByStatus = Subscription::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')->pluck('total', 'status');

        return view('central.admin.dashboard', [
            'total' => Tenant::count(),
            'byStatus' => Tenant::select('status', DB::raw('count(*) as total'))
                ->groupBy('status')->pluck('total', 'status'),
            'byProvisioning' => Tenant::select('provisioning_status', DB::raw('count(*) as total'))
                ->groupBy('provisioning_status')->pluck('total', 'provisioning_status'),
            'subsByStatus' => $subsByStatus,

            // Grouped by currency, never summed. Tenants do not share a
            // currency, so a single total would be meaningless.
            'revenue' => Payment::where('status', 'succeeded')
                ->select('currency', DB::raw('sum(amount) as total'), DB::raw('count(*) as payments'))
                ->groupBy('currency')->get(),
            'mrr' => Subscription::where('subscriptions.status', Subscription::STATUS_ACTIVE)
                ->join('plans', 'plans.id', '=', 'subscriptions.plan_id')
                ->select('plans.currency', DB::raw('sum(plans.price) as total'))
                ->groupBy('plans.currency')->get(),

            'openInvoices' => Invoice::where('status', 'open')->count(),
            'openInvoiceValue' => Invoice::where('status', 'open')
                ->select('currency', DB::raw('sum(total) as total'))
                ->groupBy('currency')->get(),

            'failedJobs' => DB::connection('central')->table('failed_jobs')->count(),

            /*
             * Backup health, on the dashboard rather than buried in a log.
             *
             * Backups were not running at all: the command existed, the suite
             * covered it, it was never scheduled, and the production image had
             * no mysqldump - so every run would have failed silently anyway.
             * Nothing anywhere would have said so. The point of surfacing the
             * AGE of the newest dump is that a backup that quietly stopped
             * looks identical to one that is working, right up until a restore
             * is needed.
             */
            'backup' => $this->backupHealth(),

            // Operational health: a failed provision is otherwise invisible
            // until the customer complains.
            'failedProvisioning' => Tenant::where('provisioning_status', 'failed')->get(),

            /*
             * Things that need an operator's attention BEFORE a customer
             * notices: a trial about to lapse, and anyone already in the grace
             * period after a failed payment. Both are recoverable while they
             * are still visible here; neither is once the workspace suspends.
             */
            'trialsEnding' => Subscription::with(['tenant', 'plan'])
                ->where('status', Subscription::STATUS_TRIALING)
                ->whereNotNull('trial_ends_at')
                ->whereBetween('trial_ends_at', [now(), now()->addDays(7)])
                ->orderBy('trial_ends_at')->limit(10)->get(),
            'inGrace' => Subscription::with(['tenant', 'plan'])
                ->whereNotNull('grace_ends_at')
                ->where('grace_ends_at', '>', now())
                ->orderBy('grace_ends_at')->limit(10)->get(),

            'newThisMonth' => Tenant::where('created_at', '>=', now()->startOfMonth())->count(),
            'planMix' => Subscription::join('plans', 'plans.id', '=', 'subscriptions.plan_id')
                ->select('plans.name', 'plans.slug', DB::raw('count(*) as total'))
                ->groupBy('plans.name', 'plans.slug')
                ->orderByDesc('total')->get(),

            'recentTenants' => Tenant::latest('created_at')->limit(6)->get(),
            'recentActivity' => AuditLog::latest('id')->limit(12)->get(),
        ]);
    }

    /**
     * Age and size of the most recent backup, for the dashboard.
     *
     * Deliberately reads the filesystem rather than a status table: what
     * matters is whether a restorable file EXISTS, not whether a job reported
     * success. A row saying "backup ok" with no dump behind it is exactly the
     * failure this is meant to catch.
     */
    private function backupHealth(): array
    {
        $root = storage_path('app/backups/tenants');

        if (! is_dir($root)) {
            return ['ok' => false, 'newest' => null, 'age' => null, 'count' => 0, 'size' => 0];
        }

        $files = [];
        foreach (glob($root.'/*/*.sql') ?: [] as $file) {
            $files[] = $file;
        }

        if ($files === []) {
            return ['ok' => false, 'newest' => null, 'age' => null, 'count' => 0, 'size' => 0];
        }

        $newest = max(array_map('filemtime', $files));
        $ageHours = (int) round((time() - $newest) / 3600);

        return [
            // Scheduled daily at 01:00, so anything older than ~2 days means a
            // run has been missed, not merely that it is late.
            'ok' => $ageHours < 48,
            'newest' => \Carbon\Carbon::createFromTimestamp($newest),
            'age' => $ageHours,
            'count' => count($files),
            'size' => array_sum(array_map('filesize', $files)),
        ];
    }

    public function tenants(Request $request)
    {
        $tenants = Tenant::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(fn ($w) => $w->where('id', 'like', $term)->orWhere('name', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        // One query for every subscription on the page, rather than one per row.
        $subs = Subscription::whereIn('tenant_id', $tenants->pluck('id'))
            ->with('plan')->get()->keyBy('tenant_id');

        return view('central.admin.tenants', compact('tenants', 'subs'));
    }

    public function tenant(string $tenantId)
    {
        $tenant = Tenant::findOrFail($tenantId);

        // The same joining code the customer sees in their own settings, built
        // from the tenant id rather than read from the tenant database - so
        // this page keeps its rule of touching no tenant HR data.
        $qrPayload = 'https://'.config('tenancy_domains.root').'/w/'.$tenant->id;

        return view('central.admin.tenant', [
            'tenant' => $tenant,
            'domains' => $tenant->domains()->pluck('domain'),
            'subscription' => $this->subscriptions->activeFor($tenant)?->load('plan'),
            'plans' => Plan::where('is_active', true)->orderBy('sort_order')->get(),
            'invoices' => Invoice::where('tenant_id', $tenantId)->latest('id')->limit(20)->get(),
            'activity' => AuditLog::where('tenant_id', $tenantId)->latest('id')->limit(25)->get(),
            'employees' => $this->employeeList($tenant),
            'qrPayload' => $qrPayload,
            'qrSvg' => (string) QrCode::format('svg')
                ->errorCorrection('M')->size(180)->margin(1)->generate($qrPayload),
        ]);
    }

    /**
     * Names and ids only, and only so an operator can pick a user to
     * impersonate. Nothing else from the tenant database reaches this panel.
     */
    private function employeeList(Tenant $tenant): array
    {
        if ($tenant->provisioning_status !== 'completed') {
            return [];
        }

        try {
            return $tenant->run(
                fn () => DB::table('users')->whereNull('deleted_at')
                    ->select('id', 'name', 'email')->orderBy('id')->limit(50)->get()->all()
            );
        } catch (Throwable) {
            return [];
        }
    }

    public function failedJobs()
    {
        return view('central.admin.jobs', [
            'jobs' => DB::connection('central')->table('failed_jobs')
                ->select('id', 'uuid', 'queue', 'failed_at')
                ->selectRaw('LEFT(exception, 400) as exception_head')
                ->orderByDesc('id')->limit(50)->get(),
            'failedProvisioning' => Tenant::where('provisioning_status', 'failed')->get(),
        ]);
    }

    // ------------------------------------------------------------------
    // Actions. Each delegates to the audited service layer, then redirects
    // back with a plain-language result.
    // ------------------------------------------------------------------

    public function changePlan(Request $request, string $tenantId)
    {
        $request->validate(['plan_id' => ['required', 'integer']]);

        $subscription = $this->subscriptionOrFail($tenantId);

        if (! $subscription) {
            return back()->with('error', 'This workspace has no subscription.');
        }

        $from = $subscription->plan;
        $to = Plan::findOrFail($request->integer('plan_id'));
        $subscription->forceFill(['plan_id' => $to->id])->save();

        AuditLog::record('subscription.plan_changed', [
            'tenant_id' => $tenantId,
            'target_type' => Subscription::class,
            'target_id' => (string) $subscription->id,
            'before' => ['plan' => $from?->slug],
            'after' => ['plan' => $to->slug],
        ]);

        // No proration and no charge: money movement belongs to the gateway,
        // not to an operator panel acting implicitly.
        return back()->with('status', "Plan changed to {$to->name}. Billing applies from the next cycle.");
    }

    public function extend(Request $request, string $tenantId)
    {
        $request->validate([
            'days' => ['required', 'integer', 'min:1', 'max:365'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $subscription = $this->subscriptionOrFail($tenantId);

        if (! $subscription) {
            return back()->with('error', 'This workspace has no subscription.');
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

        Tenant::find($tenantId)?->forceFill(['status' => Tenant::STATUS_ACTIVE])->save();

        AuditLog::record('subscription.extended', [
            'tenant_id' => $tenantId,
            'target_type' => Subscription::class,
            'target_id' => (string) $subscription->id,
            'description' => $request->string('reason'),
            'before' => ['period_end' => $before?->toIso8601String()],
            'after' => ['period_end' => $subscription->current_period_end?->toIso8601String()],
        ]);

        return back()->with('status', "Extended by {$days} day(s).");
    }

    public function suspend(Request $request, string $tenantId)
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $subscription = $this->subscriptionOrFail($tenantId);

        if (! $subscription) {
            return back()->with('error', 'This workspace has no subscription.');
        }

        $this->subscriptions->suspend($subscription, $request->string('reason'));

        return back()->with('status', 'Suspended. Data is retained; reads still work, writes are blocked.');
    }

    public function reactivate(string $tenantId)
    {
        $subscription = $this->subscriptionOrFail($tenantId);

        if (! $subscription) {
            return back()->with('error', 'This workspace has no subscription.');
        }

        $this->subscriptions->reactivate($subscription);

        return back()->with('status', 'Reactivated.');
    }

    public function impersonate(Request $request, string $tenantId)
    {
        $request->validate([
            'user_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $url = $this->impersonator->start(
                Auth::guard('super_admin')->user(),
                Tenant::findOrFail($tenantId),
                $request->integer('user_id'),
                $request->string('reason'),
            );
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('impersonation_url', $url)
            ->with('status', 'Single-use link created. It expires shortly and this access is logged.');
    }

    private function subscriptionOrFail(string $tenantId): ?Subscription
    {
        $tenant = Tenant::findOrFail($tenantId);

        return $this->subscriptions->activeFor($tenant);
    }
}
