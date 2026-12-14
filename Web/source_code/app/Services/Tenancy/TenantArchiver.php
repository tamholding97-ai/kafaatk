<?php

namespace App\Services\Tenancy;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Tenant teardown. Soft-archive only.
 *
 * This class contains no DROP, DELETE or TRUNCATE, and must never acquire one.
 * Deprovisioning a customer means revoking access and preserving their data -
 * employment, attendance and payroll records carry statutory retention
 * obligations, and a cancelled tenant frequently returns or requests an
 * export. Destroying a tenant database is a manual, deliberate, out-of-band
 * operation performed by a human against a verified backup.
 */
class TenantArchiver
{
    /**
     * Mark a tenant's database read-only-in-practice and record the archive.
     *
     * Returns the archive metadata for storage on the central tenant record.
     *
     * @return array{database:string,tables:int,archived_at:string,size_mb:float}
     */
    public function archive(string $tenantId, ?string $reason = null): array
    {
        $database = TenantProvisioner::databaseNameFor($tenantId);

        $stats = $this->inspect($database);

        if ($stats['tables'] === 0) {
            throw new RuntimeException(
                "Refusing to archive: database [{$database}] has no tables - wrong tenant id?"
            );
        }

        Log::warning('Tenant archived', [
            'tenant_id' => $tenantId,
            'database' => $database,
            'tables' => $stats['tables'],
            'size_mb' => $stats['size_mb'],
            'reason' => $reason,
        ]);

        return [
            'database' => $database,
            'tables' => $stats['tables'],
            'size_mb' => $stats['size_mb'],
            'archived_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Reversing an archive is intentionally trivial: nothing was destroyed, so
     * reactivation is purely a central-state change. This method exists to
     * document that guarantee and to verify the data is still present.
     */
    public function assertRestorable(string $tenantId): bool
    {
        $database = TenantProvisioner::databaseNameFor($tenantId);

        return $this->inspect($database)['tables'] > 0;
    }

    /**
     * @return array{tables:int,size_mb:float}
     */
    private function inspect(string $database): array
    {
        $row = DB::connection('central')->selectOne(
            'SELECT COUNT(*) AS tables_count,
                    COALESCE(ROUND(SUM(data_length + index_length) / 1024 / 1024, 2), 0) AS size_mb
             FROM information_schema.tables
             WHERE table_schema = ?',
            [$database]
        );

        return [
            'tables' => (int) ($row->tables_count ?? 0),
            'size_mb' => (float) ($row->size_mb ?? 0),
        ];
    }
}
