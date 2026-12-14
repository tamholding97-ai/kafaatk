<?php

namespace App\Jobs\Tenancy;

use App\Models\Department;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;

/**
 * Diagnostic job: writes a marker row into whichever tenant database the
 * worker resolved.
 *
 * Used by scripts/verify_jobs.php to prove that tenant context survives
 * serialisation into the queue and is restored in the worker process. Kept in
 * the application (rather than a test fixture) so the same check can be run
 * against staging, where a wrong-database write is the failure that matters
 * most and is otherwise invisible.
 *
 * Writes only to `departments`, never to attendance or payroll.
 */
class ProbeTenantContext implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public string $marker) {}

    public function handle(): void
    {
        // Fail loudly rather than writing somewhere arbitrary. A job that runs
        // with no tenant would otherwise insert into whatever connection is
        // currently default - the exact silent corruption this proves against.
        if (! tenancy()->initialized) {
            throw new RuntimeException(
                "ProbeTenantContext [{$this->marker}] ran with no tenant initialised."
            );
        }

        // Deliberately via Eloquent, not the query builder. Department uses
        // CompanyBranchTrait, so this exercises the global scope and the
        // `creating` hook in worker context - which is where the trait's
        // runningInConsole() guard used to switch both off, leaving company_id
        // and branch_id unstamped on a NOT NULL column.
        Department::create([
            'title' => $this->marker,
            'status' => 'active',
        ]);
    }

    /**
     * Reads back through the same model, so the global scope is exercised on
     * the read path too.
     */
    public static function markersFor(): array
    {
        return Department::query()
            ->where('title', 'like', '%-probe')
            ->pluck('title')
            ->all();
    }
}
