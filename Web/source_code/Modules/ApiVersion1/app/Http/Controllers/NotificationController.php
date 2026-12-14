<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\Request;
use Modules\ApiVersion1\Http\Resources\NotificationResource;
use Modules\Notification\Repositories\NotificationRepository;

class NotificationController extends Controller
{
    public function __construct(
        protected NotificationRepository $repository
    ) {}

    public function index(Request $request)
    {
        $data = NotificationResource::collection($this->repository->getPaginateData($request));

        $data['logs'] = $this->repository->logs();

        return successResponse('Notifications', $data);
    }

    public function seen($id)
    {
        try {
            $notification = $this->repository->getById($id);
            $notification->is_seen = 1;
            $notification->save();

            return successResponse('Notification seen successfully!');
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }
}
