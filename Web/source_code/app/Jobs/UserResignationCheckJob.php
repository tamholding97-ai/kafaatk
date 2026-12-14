<?php

namespace App\Jobs;

use App\Traits\LogEmployeeLifecycle;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

class UserResignationCheckJob implements ShouldQueue
{
    use Dispatchable, LogEmployeeLifecycle, Queueable;

    protected $resignations;

    /**
     * Create a new job instance.
     */
    public function __construct($resignations)
    {
        $this->resignations = $resignations;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        foreach ($this->resignations as $resignation) {
            $employee = $resignation->employee;

            if (! $employee) {
                continue;
            }

            // Update employee status
            $employee->status = 'resigned';
            $employee->save();

            // Mark resignation as executed
            $resignation->is_executed = 1;
            $resignation->save();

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
                'Type' => 'Resignation',
                'Notice Date' => $resignation->notice_date,
                'Resignation Date' => $resignation->date,
                'Reason' => $resignation->reason,
            ], $employee->id, null, $resignation->created_by);
        }
    }
}
