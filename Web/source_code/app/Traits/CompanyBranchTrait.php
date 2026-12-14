<?php

namespace App\Traits;

use App\Models\Company;
use App\Scopes\CompanyBranchScope;
use Illuminate\Support\Facades\Schema;

trait CompanyBranchTrait
{
    /**
     * Cache of "does this table have this column", keyed by table.column.
     *
     * The original called Schema::hasColumn() on EVERY insert, which is an
     * information_schema round-trip per row. Static for the process lifetime -
     * safe because the tenant schema is identical across tenants.
     *
     * @var array<string, bool>
     */
    protected static array $columnCache = [];

    protected static function bootCompanyBranchTrait()
    {
        /*
         * Registered unconditionally.
         *
         * This used to be wrapped in `if (! app()->runningInConsole())`, which
         * switched off BOTH the read scope and the write stamping for every
         * queue worker, scheduled command and artisan call. Two consequences,
         * both proven by scripts/verify_jobs.php:
         *
         *  - reads in a job saw every company's rows (harmless now that each
         *    tenant has its own database, but it was a live cross-tenant leak
         *    before), and
         *  - writes left company_id / branch_id unstamped, so a job that
         *    created a Department produced a NULL branch_id and its `created`
         *    hook then failed inserting the dependent LeaveAssign row.
         *
         * Tenant-awareness in workers is now provided by tenancy itself, so the
         * console exemption has no reason to exist.
         */
        static::addGlobalScope(new CompanyBranchScope);

        static::creating(function ($model) {
            // Central context (no tenant): nothing to stamp, and getCompanyId()
            // would rightly throw. Let the write proceed or fail on its own
            // merits rather than guessing an owner.
            if (! tenancy()->initialized) {
                return;
            }

            /*
             * NOTE: no `return false` here.
             *
             * The original aborted the save outright when no user was
             * authenticated. Returning false from `creating` cancels the insert
             * SILENTLY - no exception, no row, no log - which breaks every
             * legitimate unauthenticated write: queue jobs, scheduled commands,
             * provisioning and (from Phase 3) public tenant signup.
             */
            if (static::hasColumnCached($model->getTable(), 'company_id') && empty($model->company_id)) {
                $model->company_id = getCompanyId();
            }

            if (static::hasColumnCached($model->getTable(), 'branch_id') && empty($model->branch_id)) {
                $model->branch_id = getBranchId();
            }
        });
    }

    protected static function hasColumnCached(string $table, string $column): bool
    {
        return static::$columnCache[$table.'.'.$column] ??= Schema::hasColumn($table, $column);
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id', 'id');
    }
}
