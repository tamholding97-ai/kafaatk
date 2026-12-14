<?php

namespace App\Repositories;

use App\Models\Appointment;
use App\Models\AppointmentNote;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AppointmentRepository
{
    public function __construct(
        protected Appointment $model,
        protected User $userModel,
        protected AppointmentNote $noteModel
    ) {}

    public function getPaginateData($request, $fields = ['*'])
    {
        $query = $this->model->select($fields)
            ->with([
                'createdBy:id,name,image',
                'appointmentWith:id,name,image',
            ]);

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }

        if ($request->filled('user_id')) {
            $query->where('appointment_with', $request->user_id);
        }

        if ($request->filled('search')) {
            $query->where('title', 'like', '%'.$request->search.'%');
        }

        return $query->orderBy('date', 'desc')->paginate($request->limit ?? 10);
    }

    public function getStats(): array
    {
        $today = now()->toDateString();

        return [
            'today' => $this->model->whereDate('date', $today)->count(),
            'upcoming' => $this->model->whereDate('date', '>', $today)->count(),
            'completed' => $this->model->where('status', 'completed')->count(),
            'ongoing' => $this->model->where('status', 'approved')->whereDate('date', $today)->count(),
            'cancelled' => $this->model->where('status', 'cancelled')->count(),
        ];
    }

    public function getAttendees($attendeeIds)
    {
        return $this->userModel->whereIn('id', $attendeeIds)->get(['id', 'name', 'image']);
    }

    public function getNotes($id)
    {
        return $this->noteModel->with('user:id,name,image')->where('appointment_id', $id)->orderBy('id', 'desc')->get();
    }

    public function store($request)
    {
        $data = $request;

        $data['created_by'] = Auth::user()->id;

        $data['add_attendee'] = isset($data['add_attendee']) && $data['add_attendee'] ? true : false;

        if (isset($data['attendee_member_ids']) && is_array($data['attendee_member_ids']) && ! empty($data['attendee_member_ids'])) {
            $attendeeIds = array_filter(array_map('intval', $data['attendee_member_ids']));
            $data['attendee_member_ids'] = ! empty($attendeeIds) ? json_encode($attendeeIds) : null;
        } else {
            $data['attendee_member_ids'] = null;
        }

        $appointmentUser = $this->userModel->find($data['appointment_with']);
        if (! $appointmentUser) {
            throw new \Exception('Appointment user not found');
        }

        $data['title'] = 'Appointment with '.$appointmentUser->name;

        $appointment = $this->model->create($data);

        if ($appointment->appointment_with) {
            $message = '<b>'.e($appointment->title).'</b><br>';

            if ($appointment->description) {
                $message .= Str::limit($appointment->description, 100).'<br>';
            }

            if ($appointment->date) {
                $message .= '🗓️ <b>Date:</b> '.formatDate($appointment->date).'<br>';
            }

            $message .= '✍️ <b>Created By:</b> '.e($appointment->createdBy->name ?? 'Unknown');

            notification()->send([
                'receiver' => $appointment->appointment_with,
                'title' => $appointment->title,
                'message' => $message,
                'web_redirect_url' => route('appointment.show', $appointment->id),
                'mobile_redirect_url' => 'appointment',
            ]);
        }

        return $appointment;
    }

    public function show($id)
    {
        return $this->model->with([
            'createdBy:id,name,image',
            'appointmentWith:id,name,image',
        ])->find($id);
    }

    public function update($request, $id)
    {
        $data = $request;
        $data['add_attendee'] = isset($data['add_attendee']) && $data['add_attendee'] ? true : false;

        if (isset($data['attendee_member_ids']) && is_array($data['attendee_member_ids']) && ! empty($data['attendee_member_ids'])) {
            $attendeeIds = array_filter(array_map('intval', $data['attendee_member_ids']));
            $data['attendee_member_ids'] = ! empty($attendeeIds) ? json_encode($attendeeIds) : null;
        } else {
            $data['attendee_member_ids'] = null;
        }

        if (isset($data['appointment_with'])) {
            $appointmentUser = $this->userModel->find($data['appointment_with']);
            if (! $appointmentUser) {
                throw new \Exception('Appointment user not found');
            }
            $data['title'] = 'Appointment with '.$appointmentUser->name;
        }

        return $this->model->find($id)->update($data);
    }

    public function destroy($id)
    {
        return $this->model->find($id)->delete();
    }
}
