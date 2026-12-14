<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateAppointmentRequest;
use App\Models\Appointment;
use App\Models\AppointmentNote;
use App\Repositories\AppointmentRepository;
use App\Repositories\UserRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AppointmentController extends Controller
{
    public function __construct(
        protected AppointmentRepository $repository,
        protected UserRepository $userRepository
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Appointments');
        $selectedDateQuery = $request->get('date');
        if ($selectedDateQuery) {
            try {
                $selectedDateNormalized = str_replace('/', '-', $selectedDateQuery);
                $parts = explode('-', $selectedDateNormalized);
                if (count($parts) === 3) {
                    $ymd = sprintf('%04d-%02d-%02d', (int) $parts[2], (int) $parts[1], (int) $parts[0]);
                    $request->merge(['date' => $ymd]);
                }
                $data['selectedDate'] = $selectedDateNormalized;
            } catch (\Throwable $e) {
                Log::warning('Invalid date filter provided for appointments: '.$selectedDateQuery);
            }
        }

        $data['collection'] = $this->repository->getPaginateData($request);

        $highlightedDates = Appointment::query()
            ->pluck('date')
            ->filter()
            ->map(function ($date) {
                try {
                    return \Carbon\Carbon::parse($date)->format('d-m-Y');
                } catch (\Throwable $e) {
                    return null;
                }
            })
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $data['highlightedDates'] = $highlightedDates;

        $data['users'] = $this->userRepository->employees();
        $data['stats'] = $this->repository->getStats();

        return view('appointment.index')->with($data);
    }

    public function create()
    {
        $data['title'] = _trans('common.Create Appointment');
        $data['formTitle'] = _trans('common.Add New Appointment');
        $data['users'] = $this->userRepository->employees();

        return view('appointment.create')->with($data);
    }

    public function store(CreateAppointmentRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('appointment.index')->with('success', _trans('common.Created Successfully'));
        } catch (Exception $e) {
            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    public function show($id)
    {
        $data['title'] = _trans('common.Appointment Details');
        $data['appointment'] = $this->repository->show($id);

        if (! $data['appointment']) {
            return redirect()->route('appointment.index')->with('error', _trans('common.Data not found'));
        }

        $attendeeIds = [];
        if (! empty($data['appointment']->attendee_member_ids)) {
            $decoded = json_decode($data['appointment']->attendee_member_ids, true);
            if (is_array($decoded)) {
                $attendeeIds = array_filter(array_map('intval', $decoded));
            }
        }

        $data['attendees'] = $this->repository->getAttendees($attendeeIds);

        $data['notes'] = $this->repository->getNotes($id);

        return view('appointment.show')->with($data);
    }

    public function edit($id)
    {
        $data['title'] = _trans('common.Edit Appointment');
        $data['formTitle'] = _trans('common.Edit Appointment');
        $appointment = $this->repository->show($id);

        if (! $appointment) {
            return redirect()->route('appointment.index')->with('error', _trans('common.Data not found'));
        }

        $canEdit = $appointment->status === 'pending' && in_array(Auth::id(), [
            $appointment->created_by,
            $appointment->appointment_with,
        ]);

        if (! $canEdit) {
            return redirect()->route('appointment.index')->with('error', _trans('common.You are not authorized to edit this appointment'));
        }

        $data['appointment'] = $appointment;
        $data['users'] = $this->userRepository->employees();

        return view('appointment.edit')->with($data);
    }

    public function update(Request $request, $id)
    {
        try {
            $appointment = $this->repository->show($id);

            if (! $appointment) {
                return redirect()->route('appointment.index')->with('error', _trans('common.Data not found'));
            }

            $canEdit = $appointment->status === 'pending' && in_array(Auth::id(), [
                $appointment->created_by,
                $appointment->appointment_with,
            ]);

            if (! $canEdit) {
                return redirect()->route('appointment.index')->with('error', _trans('common.You are not authorized to update this appointment'));
            }

            $validated = $request->validate([
                'date' => ['required', 'date'],
                'start_time' => ['required'],
                'enable_physical' => ['nullable'],
                'meeting_location_type' => ['nullable', 'in:in_office,out_site'],
                'floor' => ['nullable', 'string', 'max:50'],
                'room_number' => ['nullable', 'string', 'max:100'],
                'address' => ['nullable', 'string', 'max:255'],
                'google_map' => ['nullable', 'string', 'max:255'],
                'enable_virtual' => ['nullable'],
                'meeting_platform' => ['nullable', 'in:zoom,google,external'],
                'link' => ['nullable', 'string', 'max:255'],
            ]);

            // Compose location string for unified storage
            $locationParts = [];
            if ($request->boolean('enable_virtual')) {
                $platform = $validated['meeting_platform'] ?? 'external';
                $link = trim((string) ($validated['link'] ?? ''));
                if ($link) {
                    $locationParts[] = $platform.': '.$link;
                }
            }
            if ($request->boolean('enable_physical')) {
                $pt = $validated['meeting_location_type'] ?? 'in_office';
                $floor = trim((string) ($validated['floor'] ?? ''));
                $room = trim((string) ($validated['room_number'] ?? ''));
                $addr = trim((string) ($validated['address'] ?? ''));
                $gmap = trim((string) ($validated['google_map'] ?? ''));
                $physical = collect([$pt, $floor ? 'Floor '.$floor : null, $room ? 'Room '.$room : null, $addr, $gmap])->filter()->implode(', ');
                if ($physical) {
                    $locationParts[] = $physical;
                }
            }

            $payload = array_merge($validated, [
                'location' => implode(' | ', $locationParts),
            ]);

            $this->repository->update($payload, $id);

            return redirect()->route('appointment.index')->with('success', _trans('common.Updated Successfully'));
        } catch (Exception $e) {
            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    public function updateStatus(Request $request, $id)
    {
        try {
            $appointment = $this->repository->show($id);
            if (! $appointment) {
                return redirect()->route('appointment.index')->with('error', _trans('common.Data not found'));
            }

            $canAct = in_array(Auth::id(), [$appointment->created_by, $appointment->appointment_with]);
            if (! $canAct) {
                return redirect()->route('appointment.show', $id)->with('error', _trans('common.You are not authorized for this action'));
            }

            $validated = $request->validate([
                'status' => ['required', 'in:pending,approved,completed,rejected,cancelled'],
            ]);

            $this->repository->update(['status' => $validated['status']], $id);

            return redirect()->route('appointment.show', $id)->with('success', _trans('common.Updated Successfully'));
        } catch (Exception $e) {
            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    public function storeNote(Request $request, $id)
    {
        try {
            $appointment = $this->repository->show($id);
            if (! $appointment) {
                return redirect()->route('appointment.index')->with('error', _trans('common.Data not found'));
            }

            $validated = $request->validate([
                'description' => ['required', 'string'],
            ]);

            AppointmentNote::create([
                'user_id' => Auth::id(),
                'appointment_id' => $appointment->id,
                'description' => $validated['description'],
            ]);

            return redirect()->route('appointment.show', $id)->with('success', _trans('common.Created Successfully'));
        } catch (Exception $e) {
            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    public function destroyNote($appointmentId, AppointmentNote $note)
    {
        try {
            $appointment = $this->repository->show($appointmentId);
            if (! $appointment) {
                return redirect()->route('appointment.index')->with('error', _trans('common.Data not found'));
            }

            if ((int) $note->appointment_id !== (int) $appointment->id) {
                return redirect()->route('appointment.show', $appointment->id)->with('error', _trans('common.Invalid request'));
            }

            $canDelete = in_array(Auth::id(), [
                $note->user_id,
                $appointment->created_by,
                $appointment->appointment_with,
            ]);

            if (! $canDelete) {
                return redirect()->route('appointment.show', $appointment->id)->with('error', _trans('common.You are not authorized for this action'));
            }

            $note->delete();

            return redirect()->route('appointment.show', $appointment->id)->with('success', _trans('common.Deleted Successfully'));
        } catch (Exception $e) {
            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    public function delete($id)
    {
        try {
            $this->repository->destroy($id);

            return redirect()->route('appointment.index')->with('success', _trans('common.Deleted Successfully'));
        } catch (Exception $e) {
            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    public function getEmployeesByIds(Request $request)
    {
        $employeeIds = $request->input('employee_ids', []);

        if (empty($employeeIds)) {
            return response()->json(['employees' => []]);
        }

        $employees = \App\Models\User::isActive()
            ->whereIn('id', $employeeIds)
            ->with('designation:id,title')
            ->get(['id', 'name', 'designation_id', 'image']);

        return response()->json(['employees' => $employees]);
    }
}
