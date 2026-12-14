<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\FileUploadService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\ApiVersion1\Http\Resources\AwardResource;
use Modules\ApiVersion1\Http\Resources\ProfileResource;

class UserController extends Controller
{
    public function getProfileInfo(Request $request)
    {
        $user = Auth::user()->load('personalInfo', 'attendanceConfig');
        $data['profile_info'] = new ProfileResource($user);
        $data['award_count'] = count($user->awards);
        $data['awards'] = AwardResource::collection($user->awards);

        return successResponse('Profile Info', $data);
    }

    public function updateProfileImage(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        try {
            $user = Auth::user();

            $image = [];
            if (isset($request['avatar']) && $request['avatar']->isValid()) {
                $image = [
                    'disk' => config('filesystems.default'),
                    'file' => FileUploadService::image($request['avatar'], 'user', 400, 400, $user->image),
                ];
            }

            $user->image = empty($image) ? $user->image : $image;
            $user->save();

            return successResponse('Profile image updated successfully!');
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }
}
