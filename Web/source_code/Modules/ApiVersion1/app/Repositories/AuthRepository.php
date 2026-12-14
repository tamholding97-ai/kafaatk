<?php

namespace Modules\ApiVersion1\Repositories;

use App\Models\User;

class AuthRepository
{
    public function __construct(
        protected User $user
    ) {}

    public function getUserByEmail(string $email)
    {
        return $this->user->where('email', $email)->first();
    }
}
