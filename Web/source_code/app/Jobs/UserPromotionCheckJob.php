<?php

namespace App\Jobs;

use App\Traits\LogEmployeeLifecycle;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

class UserPromotionCheckJob implements ShouldQueue
{
    use Dispatchable, LogEmployeeLifecycle, Queueable;

    protected $promotions;

    /**
     * Create a new job instance.
     */
    public function __construct($promotions)
    {
        $this->promotions = $promotions;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        foreach ($this->promotions as $promotion) {
            $employee = $promotion->employee;

            if (! $employee) {
                continue;
            }

            // Update employee's designation
            $employee->designation_id = $promotion->promotion_to_id;
            $employee->save();

            // Mark promotion as executed
            $promotion->is_executed = 1;
            $promotion->save();

            /*
             * Inside the guard, not after it.
             *
             * This block dereferenced $employee AFTER an `if ($employee)` that
             * had just established it might be null - so a lifecycle record
             * whose employee had been deleted killed the job, and every later
             * promotion/resignation/termination in the same batch went
             * unprocessed. Identical mistake in all three lifecycle jobs.
             *
             * Skipping the log is right rather than logging with a null id: the
             * entry is ABOUT an employee, and there is no employee.
             */
            $this->logLifecycle(ucfirst($promotion->type), [
                'Type' => ucfirst($promotion->type),
                // Designations are nullable and can be deleted after a
                // promotion is scheduled.
                'From Designation' => $promotion->fromPromotion?->title ?? '-',
                'To Designation' => $promotion->toPromotion?->title ?? '-',
            ], $employee->id, null, $promotion->created_by);
        }
    }
}
