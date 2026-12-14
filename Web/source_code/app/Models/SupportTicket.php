<?php

namespace App\Models;

use App\Traits\CompanyBranchTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends BaseModel
{
    use CompanyBranchTrait, HasFactory;

    protected $guarded = ['id'];

    public function getAttachmentFileAttribute($value)
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        if (is_array($value) && isset($value['disk'], $value['file'])) {
            return tenantFileUrl($value['file'], $value['disk']);
        }

        return null;
    }

    public function assigned()
    {
        return $this->belongsTo(User::class, 'assigned_id', 'id')->withTrashed();
    }

    /**
     * Ticket author.
     *
     * withTrashed() is required, not cosmetic: User uses SoftDeletes, so once an employee is
     * deleted this relation resolves to null for every ticket they ever opened, and the views
     * dereference it unguarded ($row->user->avatar in support/index + self, $model->user->avatar
     * in conversation) — which 500s the whole page. A ticket keeps its author for history.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id')->withTrashed();
    }

    public function getLastUpdateAttribute()
    {
        $latestReply = $this->replies()->latest('id')->first()?->created_at;

        return $latestReply && $latestReply > $this->updated_at
            ? $latestReply
            : $this->updated_at;
    }

    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class, 'support_ticket_id')->orderBy('id', 'ASC');
    }
}
