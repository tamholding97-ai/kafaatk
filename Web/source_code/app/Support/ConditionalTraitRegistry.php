<?php

namespace App\Support;

use App\Models\User;

class ConditionalTraitRegistry
{
    public static function forModel(object $model): array
    {
        $traits = [];

        if ($model instanceof User) {
            if (isModuleActive('SingleDeviceLogin')) {
                $traits[] = new \Modules\SingleDeviceLogin\support\SingleDeviceUser($model);
            }

            // Add more user-related module traits here...
        }

        // Add more models related module traits here using $model instanceof ...

        return $traits;
    }
}
