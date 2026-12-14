<?php

namespace App\Traits;

use App\Models\EmployeeLifecycle;
use Illuminate\Support\Facades\Auth;

trait LogEmployeeLifecycle
{
    public function logLifecycle($key, $data = [], $userId = null, $timestamp = null, $loggedById = null): void
    {
        EmployeeLifecycle::create([
            'logged_by' => $loggedById ?? Auth::id(),
            'user_id' => $userId ?? Auth::id(),
            'key' => $key,
            'data' => $data,
            'created_at' => $timestamp ?? now(),
        ]);
    }
}
