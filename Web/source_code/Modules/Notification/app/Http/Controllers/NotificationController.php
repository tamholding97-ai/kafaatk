<?php

namespace Modules\Notification\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Modules\Notification\Repositories\NotificationRepository;

use function response;

class NotificationController extends Controller
{
    public function __construct(
        protected NotificationRepository $repository
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Notifications');
        $data['collection'] = $this->repository->getPaginateData($request);

        return view('notification::index')->with($data);
    }

    public function show($id)
    {
        $data['title'] = _trans('common.Notification Details');
        $notification = $this->repository->getById($id);
        $data['notification'] = $notification;
        $this->repository->read($notification);

        return view('notification::show')->with($data);
    }

    public function sendTestNotification(Request $request)
    {

        try {
            $user = User::findOrFail($request->user);
            // send a notice to all users in the department
            notification()->send([
                'receiver' => $user,                         // Required
                'title' => 'Test Notification',
                'message' => 'Test Notification submitted.',
            ]);

            return response()->json('sent');
        } catch (Exception $exception) {
            dd($exception);
        }
    }

    public function readNotification($id)
    {
        try {
            $notification = $this->repository->getById($id);
            $this->repository->read($notification);

            if (! blank($notification->web_redirect_url)) {
                return redirect($notification->web_redirect_url);
            }

            return redirect()->route('notification.index');
        } catch (Exception $e) {
            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }
}
