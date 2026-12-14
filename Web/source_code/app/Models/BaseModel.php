<?php

namespace App\Models;

use App\Traits\ModuleSupportTraits;
use Illuminate\Database\Eloquent\Model;

class BaseModel extends Model
{
    use ModuleSupportTraits;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->initializeSupportsConditionalTraits();
    }
}
