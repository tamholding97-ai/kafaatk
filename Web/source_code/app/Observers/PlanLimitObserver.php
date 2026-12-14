<?php

namespace App\Observers;

use App\Services\Billing\PlanLimitEnforcer;
use Illuminate\Database\Eloquent\Model;

/**
 * Applies plan limits on creation, whatever created the record.
 *
 * Registered against the models that consume a paid quota. Using an observer
 * rather than validation in a FormRequest is the whole point: the web
 * controller, the ApiVersion1 mobile endpoints and the queued employee importer
 * all reach Eloquent, but only one of them goes through any given FormRequest.
 *
 * The exception propagates rather than returning false - returning false from
 * `creating` cancels the insert SILENTLY, which is exactly the bug this
 * conversion removed from CompanyBranchTrait. An over-limit create must be a
 * loud, catchable 402, not a no-op the caller mistakes for success.
 */
class PlanLimitObserver
{
    /**
     * Model class => the plan resource it consumes.
     */
    public const WATCHED = [
        \App\Models\User::class => 'employees',
        \App\Models\Branch::class => 'branches',
    ];

    public function __construct(private readonly PlanLimitEnforcer $enforcer) {}

    public function creating(Model $model): void
    {
        $resource = self::WATCHED[$model::class] ?? null;

        if ($resource === null) {
            return;
        }

        $this->enforcer->assertCanCreate($resource);
    }
}
