<?php

namespace App\Console\Commands;

use App\Models\Central\Plan;
use Illuminate\Console\Command;

/**
 * Seeds the catalogue of subscription plans into the CENTRAL database.
 *
 * A separate command rather than a database seeder because the central database
 * is not what `db:seed` targets - the framework's seeders run against the
 * default connection, which is a tenant database whenever tenancy is
 * initialised. Getting that wrong would write the platform's price list into a
 * customer's database.
 *
 * Idempotent: matches on slug and updates in place, so re-running after a price
 * change is safe and never duplicates a plan. It does NOT delete plans that are
 * no longer listed here - an existing subscription references its plan by id,
 * and removing one would orphan real customers. Retire a plan by setting
 * is_active/is_public to false in the panel instead.
 *
 * The figures below are STARTING VALUES for a new deployment. Prices are a
 * commercial decision; edit them here or in the operator panel.
 */
class CentralSeedPlans extends Command
{
    protected $signature = 'central:seed-plans {--force : Overwrite prices/limits of plans that already exist}';

    protected $description = 'Create or update the subscription plan catalogue in the central database';

    /**
     * @return array<int,array<string,mixed>>
     */
    private function plans(): array
    {
        $currency = config('billing.default_currency', 'SAR');

        return [
            [
                'slug' => 'starter',
                'name' => 'Starter',
                'description' => 'For small teams getting their attendance in order.',
                'price' => 299,
                'currency' => $currency,
                'interval' => 'monthly',
                'trial_days' => 14,
                'max_employees' => 50,
                'max_branches' => 3,
                'max_storage_mb' => 5120,
                'features' => ['attendance', 'leave', 'payroll', 'mobile_app'],
                'sort_order' => 10,
            ],
            [
                'slug' => 'business',
                'name' => 'Business',
                'description' => 'For companies running multiple branches and shifts.',
                'price' => 799,
                'currency' => $currency,
                'interval' => 'monthly',
                'trial_days' => 14,
                'max_employees' => 250,
                'max_branches' => 10,
                'max_storage_mb' => 20480,
                'features' => ['attendance', 'leave', 'payroll', 'mobile_app', 'reports', 'documents'],
                'sort_order' => 20,
            ],
            [
                'slug' => 'enterprise',
                'name' => 'Enterprise',
                'description' => 'Unlimited headcount, unlimited branches.',
                'price' => 1999,
                'currency' => $currency,
                'interval' => 'monthly',
                'trial_days' => 14,
                // null means "no limit" throughout the limit checks.
                'max_employees' => null,
                'max_branches' => null,
                'max_storage_mb' => null,
                'features' => ['attendance', 'leave', 'payroll', 'mobile_app', 'reports', 'documents', 'performance', 'priority_support'],
                'sort_order' => 30,
            ],
        ];
    }

    public function handle(): int
    {
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($this->plans() as $attributes) {
            $slug = $attributes['slug'];
            $existing = Plan::where('slug', $slug)->first();

            if ($existing && ! $this->option('force')) {
                // Never silently rewrite a live price. An operator may have
                // changed it deliberately in the panel.
                $this->line("  = {$slug} exists, left unchanged (use --force to overwrite)");
                $skipped++;

                continue;
            }

            if ($existing) {
                $existing->fill($attributes)->save();
                $this->line("  ~ {$slug} updated");
                $updated++;

                continue;
            }

            Plan::create($attributes + ['is_active' => true, 'is_public' => true]);
            $this->line("  + {$slug} created");
            $created++;
        }

        $this->info("Plans: {$created} created, {$updated} updated, {$skipped} unchanged.");

        $default = config('billing.default_plan');

        if (! Plan::where('slug', $default)->exists()) {
            $this->warn("Default signup plan [{$default}] does not exist - new signups will have no subscription.");
        }

        return self::SUCCESS;
    }
}
