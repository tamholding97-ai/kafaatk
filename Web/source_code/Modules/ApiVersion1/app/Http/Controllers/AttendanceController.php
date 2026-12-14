<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Repositories\AttendanceRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\ApiVersion1\Http\Requests\CheckinRequest;
use Modules\ApiVersion1\Http\Requests\CheckoutRequest;

class AttendanceController extends Controller
{
    public function __construct(protected AttendanceRepository $repository) {}

    public function index(Request $request)
    {
        $data = $this->repository->getPaginateData($request);

        return successResponse('Attendance History', $data);
    }

    public function checkin(CheckinRequest $request)
    {
        try {
            $this->repository->checkIn($request);

            return successResponse('Check in successfully');
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }

    public function checkout(CheckoutRequest $request)
    {
        try {
            $this->repository->checkOut($request);

            return successResponse('Check Out Successfully');
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }

    public function breakStart(Request $request)
    {
        try {
            $this->repository->breakStart($request);

            session()->put('break_start', now());

            return successResponse('Break Started');
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }

    public function breakEnd(Request $request)
    {
        try {
            $this->repository->breakEnd($request);

            session()->forget('break_start');

            return successResponse('Break End Successfully');
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }
}
