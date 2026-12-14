<?php

namespace App\Models\Leave;

use App\Models\BaseModel;
use App\Models\User;
use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class LeaveRequest extends BaseModel
{
    use CompanyBranchTrait;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'attachments' => 'json',
    ];

    protected $hidden = ['attachments'];

    protected $appends = ['attached_files'];

    public function getAttachedFilesAttribute()
    {
        $attachedFiles = [];
        if ($this->attachments) {
            foreach ($this->attachments['files'] as $file) {
                if (Storage::disk($this->attachments['disk'])->exists($file)) {
                    $attachedFiles[] = tenantFileUrl($file, $this->attachments['disk']);
                }
            }
        }

        return $attachedFiles;
    }

    public function applicant()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function type()
    {
        return $this->hasOneThrough(
            LeaveType::class, // Final model: LeaveType
            LeaveAssign::class, // Intermediate model: LeaveAssign
            'id', // Foreign key on LeaveAssign (matches LeaveRequest.leave_assign_id)
            'id', // Foreign key on LeaveType (matches LeaveAssign.type_id)
            'leave_assign_id', // Local key on LeaveRequest (points to LeaveAssign.id)
            'type_id' // Local key on LeaveAssign (points to LeaveType.id)
        );
    }

    public function assignType()
    {
        return $this->belongsTo(LeaveAssign::class, 'leave_assign_id', 'id');
    }

    public function logs()
    {
        return collect(json_decode($this->action_log));
    }

    public function leaveAssign(): BelongsTo
    {
        return $this->belongsTo(LeaveAssign::class, 'leave_assign_id', 'id');
    }

    public function substitute(): BelongsTo
    {
        return $this->belongsTo(User::class, 'substitute_id', 'id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }

    public function referredTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_to', 'id');
    }

    /**
     * Define what content should be embedded for the AI Assistant
     *
     * @return array
     */
    public function getEmbeddableContent()
    {
        $content = [
            "Leave Request ID: {$this->id}",
            "Status: {$this->status}",
            "Leave From: {$this->leave_from}",
            "Leave To: {$this->leave_to}",
            "Days: {$this->days}",
            "Reason: {$this->reason}",
        ];

        if ($this->applicant) {
            $content[] = "Applicant: {$this->applicant->name}";
        }

        if ($this->type) {
            $content[] = "Leave Type: {$this->type->name}";
        }

        if ($this->substitute) {
            $content[] = "Substitute: {$this->substitute->name}";
        }

        if ($this->response) {
            $content[] = "Response: {$this->response}";
        }

        return $content;
    }

    /**
     * Define context for this model
     *
     * @return array
     */
    public function getEmbeddingContext()
    {
        $category = 'Leave Requests';
        if ($this->applicant && $this->applicant->department) {
            $category = $this->applicant->department->title.' - Leave Requests';
        }

        return [
            'type' => class_basename($this),
            'id' => $this->id,
            'category' => $category,
        ];
    }

    public function scopeActiveToday($query)
    {
        $today = now()->toDateString();

        return $query->where('status', 'approved')
            ->whereDate('leave_from', '<=', $today)
            ->whereDate('leave_to', '>=', $today);
    }
}
