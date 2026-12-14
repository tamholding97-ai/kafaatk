<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\DutyScheduleRequest;
use App\Repositories\DutyScheduleRepository;
use Exception;
use Illuminate\Http\Request;

class DutyScheduleController extends Controller
{
    public function __construct(
        protected DutyScheduleRepository $repository
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Duty Schedule');
        $data['collection'] = $this->repository->getPainageData($request);

        return view('duty_schedule.index')->with($data);
    }

    public function create()
    {
        $data['title'] = _trans('common.Create Duty Schedule');

        return view('duty_schedule.create')->with($data);
    }

    public function store(DutyScheduleRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('dutySchedule.index')->with('success', 'Duty Schedule created successfully.');
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function edit($id)
    {
        $data['title'] = 'Edit Duty Schedule';
        $data['dutySchedule'] = $this->repository->show($id);

        return view('duty_schedule.edit')->with($data);
    }

    public function update(DutyScheduleRequest $request, $id)
    {
        try {
            $this->repository->update($request->validated(), $id);

            return redirect()->route('dutySchedule.index')->with('success', 'Duty Schedule updated successfully.');
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function delete($id)
    {
        try {
            $this->repository->destroy($id);

            return redirect()->back()->with('success', 'Duty Schedule deleted successfully.');
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }
}
