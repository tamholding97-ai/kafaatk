<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class CompanyBranchScope implements Scope
{
    /**
     * Tables that are tenant-wide rather than branch-specific.
     *
     * `company_configs` was in the original list but no such table exists in
     * the schema - a leftover from the multi-tenant edition this product was
     * forked from. Kept out deliberately.
     */
    protected const BRANCH_EXEMPT_TABLES = ['settings', 'branches', 'companies'];

    public function apply(Builder $builder, Model $model)
    {
        // Central context: there is no tenant, so there is nothing to scope to.
        // Returning early rather than calling getCompanyId() (which throws by
        // design) keeps central-side tooling - migrations, provisioning, the
        // super-admin panel - working without a tenant.
        if (! tenancy()->initialized) {
            return;
        }

        $table = $model->getTable();

        // Inside a tenant database this is a tautology: every row is company 1.
        // It is applied anyway so that behaviour is identical whether or not a
        // future deployment shares a database, and so that a mis-seeded row
        // with a foreign company_id can never surface.
        $builder->where($table.'.company_id', '=', getCompanyId());

        if ($this->shouldFilterByBranch($table)) {
            $builder->where($table.'.branch_id', '=', getBranchId());
        }
    }

    /**
     * Branch filtering reflects which branch the CURRENT USER is looking at -
     * it is a UI-scoping concern, not a data-isolation one.
     *
     * So it is applied only when a user is actually authenticated. In a queue
     * worker or scheduled command there is no user, and filtering to some
     * arbitrary default branch would silently process only part of the
     * tenant's data - e.g. auto-checkout running for branch 1 only.
     */
    protected function shouldFilterByBranch(string $table): bool
    {
        if (in_array($table, self::BRANCH_EXEMPT_TABLES, true)) {
            return false;
        }

        if (! Auth::hasUser() && ! Auth::check()) {
            return false;
        }

        return ! $this->isLoginRequest();
    }

    protected function isLoginRequest()
    {
        $currentRoute = request()->route()?->getName();

        return in_array($currentRoute, [
            'login',
        ]);
    }
}
