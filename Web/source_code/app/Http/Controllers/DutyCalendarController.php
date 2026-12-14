<?php

namespace App\Http\Controllers;

use App\Repositories\DutyCalendarRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DutyCalendarController extends Controller
{
    public function __construct(
        protected DutyCalendarRepository $repository
    ) {}

    public function calendarEvent(Request $request)
    {
        try {
            $data = $this->repository->getDutyCalendar($request->employee_id);

            return response()->json($data);
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }
}
