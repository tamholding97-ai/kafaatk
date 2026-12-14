<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Base class for every model that lives in the CENTRAL database.
 *
 * The connection is pinned by name rather than inherited from the default.
 * Under database-per-tenant the default connection is swapped to the resolved
 * tenant's database for the duration of a request, so a central model relying
 * on the default would silently read from - or worse, write to - a tenant
 * database. Pinning removes that entire class of bug.
 *
 * Central models must never be given a CompanyBranchTrait-style global scope:
 * they are intentionally cross-tenant, and access control for them is the
 * super-admin guard, not a query scope.
 */
abstract class CentralModel extends Model
{
    protected $connection = 'central';
}
