<?php

namespace App\Console\Commands;

use App\Services\Billing\SubscriptionManager;
use Illuminate\Console\Command;

/**
 * Withdraw access from subscriptions whose grace period has run out.
 *
 * CENTRAL only.
 *
 * This closes a real gap: SubscriptionManager::sweepExpired() existed and was
 * covered by the verification suite, but nothing in production ever called it.
 * A failed payment therefore moved a workspace to past_due, opened a grace
 * period - and then nothing happened, ever. Workspaces would have sat in grace
 * indefinitely, using the product without paying.
 *
 * Suspension withdraws ACCESS, never data. Nothing here deletes anything, and
 * paying reverses it.
 */
class BillingSweep extends Command
{
    protected $signature = 'billing:sweep {--dry-run : Report who would be suspended without changing anything}';

    protected $description = 'Suspend subscriptions whose grace period and retry budget are exhausted';

    public function handle(SubscriptionManager $subscriptions): int
    {
        if ($this->option('dry-run')) {
            // Deliberately reports rather than calling the sweep: there is no
            // "pretend" mode on a state machine, and a dry run that mutates is
            // worse than no dry run.
            $candidates = \App\Models\Central\Subscription::query()
                ->where('status', \App\Models\Central\Subscription::STATUS_PAST_DUE)
                ->whereNotNull('grace_ends_at')
                ->where('grace_ends_at', '<=', now())
                ->pluck('tenant_id');

            $this->info('Dry run. Would suspend: '.($candidates->implode(', ') ?: 'nobody'));

            return self::SUCCESS;
        }

        $suspended = $subscriptions->sweepExpired();

        if ($suspended === []) {
            $this->info('Nothing to sweep.');

            return self::SUCCESS;
        }

        foreach ($suspended as $tenantId) {
            $this->warn("  suspended: {$tenantId}");
        }

        $this->info(count($suspended).' workspace(s) suspended. Data retained; paying restores access.');

        return self::SUCCESS;
    }
}
