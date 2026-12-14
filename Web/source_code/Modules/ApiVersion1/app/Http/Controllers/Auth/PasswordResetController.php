<?php

namespace Modules\ApiVersion1\Http\Controllers\Auth;

use Exception;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Modules\ApiVersion1\Http\Requests\LinkEmailRequest;
use Modules\ApiVersion1\Http\Requests\ResetPasswordRequest;
use Modules\ApiVersion1\Http\Requests\UpdatePasswordRequest;

class PasswordResetController extends Controller
{
    public function changePassword(UpdatePasswordRequest $request)
    {
        try {
            $user = $request->user();

            if (! Hash::check($request->current_password, $user->password)) {
                throwException('The provided password does not match your current password.');
            }
            $user->update([
                'password' => Hash::make($request->password),
            ]);

            return successResponse('Password updated successfully.');
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function sendResetEmail(LinkEmailRequest $request)
    {
        $token = Str::uuid()->toString();

        // Store the plain token in the database (hash it only during verification)
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            ['token' => $token, 'created_at' => now()]
        );

        // Generate a signed URL for password reset (without exposing email)
        $url = URL::temporarySignedRoute(
            'reset-password',
            now()->addMinutes(30), // Expiry time
            ['token' => $token]
        );

        // Replace backend URL with frontend URL
        $url = str_replace(env('APP_URL'), env('FRONTEND_URL'), $url);

        // Send reset link via email
        Mail::to($request->email)->send(new ResetPasswordLink($url));

        return response()->json(['message' => 'Reset Password link sent to your email.']);
    }

    public function resetPassword(ResetPasswordRequest $request)
    {
        $resetRecord = DB::table('password_reset_tokens')->where('token', $request->token)->first();

        if (! $resetRecord) {
            return errorResponse('Invalid or expired token', 400);
        }

        $user = $resetRecord->email;

        $user = $this->repository->getUserByEmail($user);

        if (! $user) {
            return errorResponse('No admin found with this email', 404);
        }

        $user->update(['password' => Hash::make($request->password)]);

        DB::table('password_reset_tokens')->where('email', $resetRecord->email)->delete();

        return successResponse('Password reset successfully');
    }
}
