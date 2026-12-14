<?php

namespace App\Observers;

use App\Models\SalaryConfiguration;
use App\Traits\LogEmployeeLifecycle;
use Carbon\Carbon;

class SalaryConfigurationObserver
{
    use LogEmployeeLifecycle;

    /**
     * Handle the SalaryConfiguration "updated" event.
     */
    public function updated(SalaryConfiguration $salaryConfiguration): void
    {
        $changes = $salaryConfiguration->getChanges();
        $original = $salaryConfiguration->getOriginal();

        // Check if basic_salary or gross_salary changed
        $salaryFields = ['basic_salary', 'gross_salary'];
        $changedFields = array_intersect(array_keys($changes), $salaryFields);

        if (empty($changedFields)) {
            return;
        }

        $logData = [];

        if (in_array('basic_salary', $changedFields)) {
            $previousBasic = $original['basic_salary'] ?? 0;
            if ($previousBasic > 0) {
                $logData['Previous Basic Salary'] = $previousBasic;
            }
            $logData['New Basic Salary'] = $changes['basic_salary'];
        }

        if (in_array('gross_salary', $changedFields)) {
            $previousGross = $original['gross_salary'] ?? 0;
            if ($previousGross > 0) {
                $logData['Previous Gross Salary'] = $previousGross;
            }
            $logData['New Gross Salary'] = $changes['gross_salary'];
        }

        $this->logLifecycle(
            'Salary Updated',
            $logData,
            $salaryConfiguration->user_id
        );

        // Only calculate next_reminder_date if it wasn't manually updated
        if (! array_key_exists('next_reminder_date', $changes)) {
            $this->updateNextReminderDate($salaryConfiguration);
        }
    }

    /**
     * Update next_reminder_date based on increment cycle setting
     */
    protected function updateNextReminderDate(SalaryConfiguration $salaryConfiguration): void
    {
        // Only update next_reminder_date for permanent users (not probation users transitioning to permanent)
        $user = $salaryConfiguration->user;
        if (! $user || strtolower($user->status) !== 'permanent') {
            return;
        }

        $incrementCycle = (int) globalSetting('increment_cycle', 'base_settings') ?: 12;

        // Calculate new date from previous next_reminder_date or current date
        $baseDate = $salaryConfiguration->getOriginal('next_reminder_date')
            ? Carbon::parse($salaryConfiguration->getOriginal('next_reminder_date'))
            : Carbon::now();

        $newReminderDate = $baseDate->addMonths($incrementCycle);

        // Use query builder to avoid triggering observer again
        SalaryConfiguration::where('id', $salaryConfiguration->id)
            ->update(['next_reminder_date' => $newReminderDate->format('Y-m-d')]);
    }
}