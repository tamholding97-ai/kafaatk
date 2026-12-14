<?php

namespace App\Http\Controllers\Central\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\AuditLog;
use App\Models\Central\Tenant;
use App\Services\Tenancy\TenantArchiver;
use DateTimeZone;
use Illuminate\Http\Request;
use Throwable;

/**
 * Editing a workspace's central record: its display name, timezone, currency,
 * and its archive state.
 *
 * What this deliberately CANNOT do:
 *
 *  - Change a workspace's id/subdomain. It is the database name
 *    (`tenant_<id>`), the hostname, and the key every central row references.
 *    Renaming it is a migration, not a form field.
 *  - Delete anything. "Archive" revokes access and records the fact; it never
 *    drops a database. Employment, attendance and payroll records carry
 *    statutory retention obligations and a cancelled customer routinely
 *    returns or asks for an export. Destroying a tenant database is a manual,
 *    out-of-band act performed by a human against a verified backup - see
 *    App\Services\Tenancy\TenantArchiver, which contains no DROP by design.
 */
class TenantCrudController extends Controller
{
    public function __construct(private readonly TenantArchiver $archiver) {}

    public function edit(string $tenantId)
    {
        return view('central.admin.tenant-edit', [
            'tenant' => Tenant::findOrFail($tenantId),
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    public function update(Request $request, string $tenantId)
    {
        $tenant = Tenant::findOrFail($tenantId);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'admin_email' => ['nullable', 'email:rfc', 'max:255'],
            'timezone' => ['nullable', 'timezone'],
            'currency' => ['nullable', 'string', 'size:3'],
        ]);

        $before = [
            'name' => $tenant->name,
            'admin_email' => $tenant->admin_email,
            'timezone' => $tenant->timezone,
            'currency' => $tenant->currency,
        ];

        foreach ($data as $key => $value) {
            $tenant->setAttribute($key, $value);
        }
        $tenant->save();

        AuditLog::record('tenant.updated', [
            'tenant_id' => $tenant->id,
            'target_type' => Tenant::class,
            'target_id' => $tenant->id,
            'before' => $before,
            'after' => $data,
        ]);

        return redirect()
            ->route('central.admin.ui.tenant', $tenant->id)
            ->with('status', 'Workspace updated.');
    }

    /**
     * Revoke access and record the archive. Nothing is destroyed.
     */
    public function archive(Request $request, string $tenantId)
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $tenant = Tenant::findOrFail($tenantId);

        if ($tenant->status === Tenant::STATUS_ARCHIVED) {
            return back()->with('error', 'That workspace is already archived.');
        }

        try {
            // Refuses if the database is missing or empty, which would mean the
            // id is wrong and we are about to archive the wrong customer.
            $meta = $this->archiver->archive($tenant->id, $request->string('reason'));
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $tenant->setAttribute('status', Tenant::STATUS_ARCHIVED);
        // archived_at is a real column (Tenant::getCustomColumns) so it stays
        // queryable; the fuller metadata rides in the `data` JSON blob.
        $tenant->setAttribute('archived_at', now());
        $tenant->setAttribute('archive', $meta);
        $tenant->save();

        AuditLog::record('tenant.archived', [
            'tenant_id' => $tenant->id,
            'target_type' => Tenant::class,
            'target_id' => $tenant->id,
            'description' => $request->string('reason'),
            'after' => $meta,
        ]);

        return back()->with('status',
            "Archived. {$meta['tables']} tables ({$meta['size_mb']} MB) are retained and restorable.");
    }

    /**
     * Reversing an archive is purely a central-state change, because the
     * archive never destroyed anything. The data is verified present first, so
     * a workspace is never advertised as restored when it is not.
     */
    public function restore(string $tenantId)
    {
        $tenant = Tenant::findOrFail($tenantId);

        if ($tenant->status !== Tenant::STATUS_ARCHIVED) {
            return back()->with('error', 'That workspace is not archived.');
        }

        if (! $this->archiver->assertRestorable($tenant->id)) {
            return back()->with('error',
                'Refusing to restore: the workspace database has no tables. Restore it from a backup first.');
        }

        $tenant->setAttribute('status', Tenant::STATUS_ACTIVE);
        $tenant->setAttribute('archived_at', null);
        $tenant->save();

        AuditLog::record('tenant.restored', [
            'tenant_id' => $tenant->id,
            'target_type' => Tenant::class,
            'target_id' => $tenant->id,
        ]);

        return back()->with('status', 'Workspace restored and reachable again.');
    }
}
