<?php

namespace Modules\ApiVersion1\Http\Controllers\Auth;

use Exception;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Modules\ApiVersion1\Http\Requests\LoginRequest;
use Modules\ApiVersion1\Http\Resources\AuthUserResource;
use Modules\ApiVersion1\Repositories\AuthRepository;

class LoginController extends Controller
{
    public function __construct(
        protected AuthRepository $repository
    ) {}

    public function login(LoginRequest $request)
    {
        try {
            $credentials = $request->only('email', 'password', 'remember_me');
            $user = $this->repository->getUserByEmail($credentials['email']);

            if (! $user) {
                return errorResponse('The provided email address do not match our records');
            }

            if (! Hash::check($credentials['password'], $user->password)) {
                return errorResponse('The provided password do not match our records');
            }

            $token = $user->createToken('AdminAccess')->plainTextToken;
            $user['token'] = $token;
            $data = new AuthUserResource($user);

            return successResponse('Login successful', $data);
        } catch (Exception $exception) {
            catchHandler($exception);
        }
    }
}
