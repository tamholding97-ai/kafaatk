<?php

namespace Modules\EmployeeRewards\Models;

use App\Models\BaseModel;
use App\Models\User;
use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Award extends BaseModel
{
    use CompanyBranchTrait, HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
        'expire_date' => 'date',
        'show_popup' => 'boolean',
    ];

    /**
     * Get the user that received the award
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * Get the user who created the award
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who updated the award
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Get the award type
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(AwardType::class, 'award_type_id');
    }

    /**
     * Check if the award is expired
     */
    public function isExpired(): bool
    {
        return $this->expire_date && $this->expire_date->isPast();
    }

    /**
     * Check if the award is active
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if the award is on hold
     */
    public function isOnHold(): bool
    {
        return $this->status === 'hold';
    }

    /**
     * Check if the award is executed
     */
    public function isExecuted(): bool
    {
        return $this->status === 'executed';
    }

    public function scopeActiveAward($query)
    {
        return $query->with('type') // make sure 'type' is loaded
            ->whereHas('type', function ($query) {
                $query->where('status', 'active')
                    ->where('duration', '>', 0); // check only those with duration
            })
            ->get()
            ->filter(function ($award) {
                if (! $award->type || ! $award->type->duration) {
                    return false;
                }

                $expiry = $award->date->copy()->addDays($award->type->duration);

                return now()->lte($expiry); // now <= date + duration
            })
            ->values();
    }

    public function awardTypes(): BelongsTo
    {
        return $this->belongsTo(AwardType::class, 'award_type_id');
    }
}
