<?php

namespace App\Observers;

use App\Models\UserWisePermission;
use Illuminate\Support\Facades\Cache;

class UserWisePermissionObserver
{
    /**
     * Handle the UserWisePermission "created" event.
     */
    public function created(UserWisePermission $permission): void
    {
        $this->updateUserPermissionCache($permission);
    }

    /**
     * Handle the UserWisePermission "updated" event.
     */
    public function updated(UserWisePermission $permission): void
    {
        $this->updateUserPermissionCache($permission);
    }

    /**
     * Handle the UserWisePermission "deleted" event.
     */
    public function deleted(UserWisePermission $permission): void
    {
        $this->clearUserPermissionCache($permission);
    }

    /**
     * Handle the UserWisePermission "restored" event.
     */
    public function restored(UserWisePermission $permission): void
    {
        $this->updateUserPermissionCache($permission);
    }

    /**
     * Handle the UserWisePermission "force deleted" event.
     */
    public function forceDeleted(UserWisePermission $permission): void
    {
        $this->clearUserPermissionCache($permission);
    }

    protected function updateUserPermissionCache(UserWisePermission $permission)
    {
        Cache::put(
            "user_permissions_{$permission->user_id}",
            $permission->permissions
        );

        Cache::forget("sidebar_menus_{$permission->user_id}");
    }

    protected function clearUserPermissionCache(UserWisePermission $permission)
    {
        Cache::forget("user_permissions_{$permission->user_id}");
    }
}
