<?php

namespace App\Models\Leave;

use App\Models\BaseModel;
use App\Traits\CompanyBranchTrait;

// use Modules\AiAssistant\Traits\AIAssistantIntegration;

class LeaveType extends BaseModel
{
    use CompanyBranchTrait;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    // getEmbeddableContent method removed - will be restored when embeddings table is created

    public function isPaid()
    {
        return $this->is_paid == 1 ? 'Yes' : 'No';
    }

    // getEmbeddingContext method removed - will be restored when embeddings table is created
}
