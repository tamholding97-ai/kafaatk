<?php

namespace App\Jobs;

use App\Traits\LogEmployeeLifecycle;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class UserTerminationCheckJob implements ShouldQueue
{
    use Dispatchable, LogEmployeeLifecycle, Queueable;

    protected $terminations;

    /**
     * Create a new job instance.
     */
    public function __construct($terminations)
    {
        $this->terminations = $terminations;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        foreach ($this->terminations as $termination) {
            $employee = $termination->employee;

            if (! $employee) {
                continue;
            }

            // Set employee status based on termination type
            switch ($termination->type) {
                case 'retirement':
                    $employee->status = 'retired';
                    break;
                case 'layoff':
                    $employee->status = 'layoff';
                    break;
                default:
                    $employee->status = 'terminated';
                    break;
            }

            $employee->save(); // persist changes

            // Mark termination as executed
            $termination->is_executed = 1;
            $termination->save();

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
            $this->logLifecycle(ucfirst($employee->status), [
                'Type' => ucfirst($termination->type),
                'Notice Date' => $termination->notice_date,
                'Termination Date' => $termination->date,
                'Reason' => $termination->reason,
            ], $employee->id, null, $termination->created_by);
        }
    }
}
