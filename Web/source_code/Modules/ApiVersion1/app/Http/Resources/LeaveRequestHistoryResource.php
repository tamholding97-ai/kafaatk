<?php

namespace Modules\ApiVersion1\Http\Resources;

class LeaveRequestHistoryResource extends BaseResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'apply_date' => $this->apply_date,
            'leave_from' => $this->leave_from,
            'leave_to' => $this->leave_to,
            'days' => $this->days,
            'reason' => $this->reason,
            'status' => $this->status,
            'referred_to' => @$this->referredTo->name,
            'type' => $this->type->name,
        ];
    }
}
