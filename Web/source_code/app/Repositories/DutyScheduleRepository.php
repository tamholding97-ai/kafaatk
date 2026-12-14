<?php

namespace App\Repositories;

use App\Models\Attendance\DutySchedule;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

class DutyScheduleRepository
{
    use \App\Traits\NotifiesDecisions;

    public function __construct(
        protected DutySchedule $model
    ) {}

    public function getPainageData($request, $fields = ['*'])
    {
        return $this->model
            ->select($fields)
            ->when($request->search, fn ($query) => $query->where('shift', 'like', "%$request->search%"))
            ->latest('id')
            ->paginate($request->limit ?? 10);
    }

    public function index()
    {
        $data['title'] = 'Duty Schedule';
        $data['schedules'] = $this->model->query()->get();

        return $data;
    }

    public function show($id)
    {
        return $this->model->find($id);
    }

    public function store($request)
    {
        $today = Carbon::today();

        // Determine end date
        if ($request['end_on_same_date'] == 1) {
            $endDate = $today->copy();
        } else {
            $endDate = $today->copy()->addDay();
        }

        $startTime = $today->copy()->format('Y-m-d').' '.$request['start_time'];
        $endTime = $endDate->copy()->format('Y-m-d').' '.$request['end_time'];

        $to = Carbon::createFromFormat('Y-m-d H:i', $startTime);
        $from = Carbon::createFromFormat('Y-m-d H:i', $endTime);

        $diffInMinutes = $to->diffInMinutes($from);
        $request['hour'] = $diffInMinutes / 60;
        $request['start_time'] = rollbackTime($request['start_time']);
        $request['end_time'] = rollbackTime($request['end_time']);

        return $this->model->create($request);
    }

    public function update($request, $id)
    {
        $dutySchedule = $this->model->findOrFail($id);

        $today = Carbon::today();

        $st = explode(':', $request['start_time']);
        $ed = explode(':', $request['end_time']);

        if ($request['end_on_same_date'] == 1) {
            $endDate = $today->copy();
        } else {
            $endDate = $today->copy()->addDay();
        }

        if (count($st) > 2) {
            $startTime = $today->copy()->format('Y-m-d').' '.$request['start_time'];
        } else {
            $startTime = $today->copy()->format('Y-m-d').' '.$request['start_time'].':00';
        }

        if (count($ed) > 2) {
            $endTime = $endDate->copy()->format('Y-m-d').' '.$request['end_time'];
        } else {
            $endTime = $endDate->copy()->format('Y-m-d').' '.$request['end_time'].':00';
        }

        $to = Carbon::createFromFormat('Y-m-d H:i:s', $startTime);
        $from = Carbon::createFromFormat('Y-m-d H:i:s', $endTime);

        $diffInMinutes = $to->diffInMinutes($from);
        $hour = $diffInMinutes / 60;

        $request['hour'] = $hour;
        $request['start_time'] = rollbackTime($request['start_time']);
        $request['end_time'] = rollbackTime($request['end_time']);

        $timesChanged = $dutySchedule->start_time !== $request['start_time']
            || $dutySchedule->end_time !== $request['end_time'];

        $updated = $dutySchedule->update($request);

        /*
         * Only when the TIMES moved.
         *
         * Renaming a shift or correcting its description does not change when
         * anyone has to be at work, and a notification for that is noise -
         * which is how people learn to ignore the ones that matter.
         *
         * Addressed to the employees actually on this shift, read from
         * user_duty_schedules. A shift template carries no department, so
         * notifyBroadcast would have meant "everyone".
         */
        if ($timesChanged) {
            $affected = DB::table('user_duty_schedules')
                ->where('duty_schedule_id', $dutySchedule->id)
                ->pluck('user_id')
                ->all();

            $this->notifyDecision(
                $affected,
                'Your shift times have changed',
                'The '.($dutySchedule->shift ?? 'your').' shift now runs '
                    .formatTime($dutySchedule->start_time).' - '.formatTime($dutySchedule->end_time).'.',
                route('dutySchedule.index'),
                'duty_schedule',
            );
        }

        return $updated;
    }

    public function destroy($id)
    {
        $dutySchedule = $this->model->findOrFail($id);

        return $dutySchedule->delete();
    }

    public function bulkStore($request)
    {
        try {
            DB::beginTransaction();

            $uploadFile = $request->file('file');
            $filePath = $uploadFile->getRealPath();

            $file = fopen($filePath, 'r');
            $firstLine = true;
            $lineNumber = 0;

            // First, scan for duplicates in the entire file
            while ($data = fgetcsv($file)) {
                if (! $firstLine) {
                    $shift = trim($data[1]);
                    $startTime = trim($data[2]);
                    $endTime = trim($data[3]);

                    if (! $shift || ! $startTime || ! $endTime) {
                        throw new Exception("Missing data at line numbers: $lineNumber");
                    }
                }
                $firstLine = false;
                $lineNumber++;
            }

            fseek($file, 0);
            $firstLine = true;

            while ($data = fgetcsv($file)) {
                if (! $firstLine) {
                    $shiftName = trim($data[0]);
                    $startTime = trim($data[1]);
                    $endTime = trim($data[2]);
                    $considerTime = trim($data[3]) ?? 0;
                    $endOnSameDate = trim($data[4]) ?? 1;

                    if ($endOnSameDate == 1) {
                        $endDate = date('Y-m-d');
                    } else {
                        $endDate = date('Y-m-d', strtotime('+1 day'));
                    }

                    $startTime = date('Y-m-d').' '.$startTime.':00';
                    $endTime = $endDate.' '.$endTime.':00';
                    $to = Carbon::createFromFormat('Y-m-d H:s:i', $startTime);
                    $from = Carbon::createFromFormat('Y-m-d H:s:i', $endTime);
                    $diffInMinutes = $to->diffInMinutes($from);
                    $hours = $diffInMinutes / 60;

                    DutySchedule::firstOrCreate(
                        [
                            'shift' => $shiftName,
                            'start_time' => $startTime,
                            'end_time' => $endTime,
                            'company_id' => getCompanyId(),
                            'branch_id' => getBranchId(),
                        ],
                        [
                            'hour' => $hours,
                            'consider_time' => $considerTime,
                            'end_on_same_date' => $endOnSameDate,
                            'status' => 'active',
                        ],
                    );
                }
                $firstLine = false;
            }

            DB::commit();

            return true;
        } catch (Exception $exception) {
            DB::rollBack();
            throw $exception;
        }
    }
}
