<?php

namespace App\Services\Billing;

use App\Exceptions\PlanLimitExceededException;
use App\Models\Central\Plan;
use App\Models\Central\Subscription;
use Illuminate\Support\Facades\DB;

/**
 * Enforces plan limits at the point of creation.
 *
 * Enforcement lives here and is called from model `creating` hooks rather than
 * from form requests, because a form request only guards the one controller
 * that uses it. The brief requires that an over-limit tenant cannot bypass the
 * limit "via direct API call" - and this application has three separate ways to
 * create a user (web controller, the ApiVersion1 mobile endpoints, and the
 * queued importer). A model hook covers all of them by construction.
 *
 * Counts are read from the CURRENT TENANT's database. There is no cross-tenant
 * query here and no way for one tenant's headcount to affect another's.
 */
class PlanLimitEnforcer
{
    /**
     * Resource key => the tenant table it is counted from.
     *
     * `employees` counts non-deleted users; a soft-deleted employee should not
     * consume a seat the customer is paying for.
     */
    private const COUNTABLE = [
        'employees' => ['table' => 'users', 'soft_deletes' => true],
        'branches' => ['table' => 'branches', 'soft_deletes' => true],
    ];

    public function __construct(private readonly SubscriptionManager $subscriptions) {}

    /**
     * @throws PlanLimitExceededException
     */
    public function assertCanCreate(string $resource): void
    {
        $plan = $this->currentPlan();

        // No subscription yet: provisioning, an internal tenant, or a customer
        // predating billing. Deliberately permissive - an operational gap is
        // not an attack, and blocking here would break tenant provisioning
        // itself, which creates the first admin user before any plan exists.
        if (! $plan) {
            return;
        }

        $limit = $plan->limitFor($resource);

        // NULL means unlimited. Checked explicitly so "no limit" is never
        // mistaken for "a limit of zero".
        if ($limit === null) {
            return;
        }

        $used = $this->countOf($resource);

        if ($used >= $limit) {
            throw new PlanLimitExceededException($resource, $used, $limit, $plan->name);
        }
    }

    public function assertFeatureEnabled(string $feature): void
    {
        $plan = $this->currentPlan();

        if (! $plan || $plan->allowsFeature($feature)) {
            return;
        }

        throw new PlanLimitExceededException(
            $feature, 0, 0, $plan->name,
            "The {$plan->name} plan does not include {$feature}."
        );
    }

    /**
     * @return array{used:int,limit:int|null,remaining:int|null}
     */
    public function usage(string $resource): array
    {
        $limit = $this->currentPlan()?->limitFor($resource);
        $used = $this->countOf($resource);

        return [
            'used' => $used,
            'limit' => $limit,
            'remaining' => $limit === null ? null : max(0, $limit - $used),
        ];
    }

    protected function countOf(string $resource): int
    {
        $spec = self::COUNTABLE[$resource] ?? null;

        if (! $spec) {
            return 0;
        }

        $query = DB::table($spec['table']);

        if ($spec['soft_deletes']) {
            $query->whereNull('deleted_at');
        }

        return $query->count();
    }

    protected function currentPlan(): ?Plan
    {
        if (! tenancy()->initialized) {
            return null;
        }

        // The subscription lives centrally; the counts above live in the tenant
        // database. Both are correct for the tenant currently initialised.
        $subscription = Subscription::where('tenant_id', tenant('id'))
            ->whereNotIn('status', [Subscription::STATUS_CANCELLED, Subscription::STATUS_EXPIRED])
            ->latest('id')
            ->first();

        return $subscription?->plan;
    }
}
