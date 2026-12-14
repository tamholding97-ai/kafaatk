<?php

namespace App\Observers;

use App\Models\User;
use App\Traits\LogEmployeeLifecycle;

class UserObserver
{
    use LogEmployeeLifecycle;

    /**
     * Handle the User "updated" event.
     */
    public function updated(User $user): void
    {
        $changes = $user->getChanges();
        $original = $user->getOriginal();

        // Check if status changed
        if (! array_key_exists('status', $changes)) {
            return;
        }

        $previousStatus = strtolower($original['status'] ?? '');
        $newStatus = strtolower($changes['status']);

        // When status changes to contract or other non-reviewable statuses, clear next_reminder_date
        if (!in_array($newStatus, ['probition', 'probation', 'permanent'])) {
            $this->clearNextReminderDate($user);
        }

        $this->logLifecycle(
            "Employment Status: " . ucfirst($previousStatus) . " → " . ucfirst($newStatus),
            [
                'From' => ucfirst($previousStatus),
                'To' => ucfirst($newStatus)
            ],
            $user->id
        );
    }

    /**
     * Clear next_reminder_date for contract users
     */
    protected function clearNextReminderDate(User $user): void
    {
        $salaryConfig = $user->salaryConfig;

        if (! $salaryConfig) {
            return;
        }

        $salaryConfig->update([
            'next_reminder_date' => null
        ]);
    }
}