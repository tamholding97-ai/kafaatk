<?php

namespace Modules\Bulletin\Services;

use Illuminate\Support\Facades\Auth;
use Modules\Bulletin\Models\Bulletin;

class BulletinService
{
    public function bulletins($onlyTitle = false)
    {
        $bulletins = Bulletin::query()
            ->active()
            ->where('start_at', '<=', now()->format('Y-m-d'))
            ->where('end_at', '>=', now()->format('Y-m-d'))
            ->where(function ($query) {
                $query->where('target_type', 'all')
                    ->orWhere(function ($q) {
                        $q->where('target_type', 'department_wise')
                            ->where('department_id', Auth::user()->department_id);
                    });
            });

        return $onlyTitle ? $bulletins->pluck('title')->toArray() : $bulletins->get(['id', 'title']);
    }
}
