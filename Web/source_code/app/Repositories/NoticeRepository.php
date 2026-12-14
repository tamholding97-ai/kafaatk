<?php

namespace App\Repositories;

use App\Facades\Pdf;
use App\Models\Department;
use App\Models\Notice;
use App\Services\FileUploadService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\SocialNotify\Jobs\NotifyDepartmentJob;

class NoticeRepository
{
    use \App\Traits\NotifiesDecisions;

    public function __construct(protected Notice $model) {}

    public function getPaginateData($request, $fields = ['*'])
    {
        return $this->model
            ->select($fields)
            ->with(['createdBy:id,name'])
            ->latest('id')
            ->when($request->department_id, fn ($query, $departmentId) => $query->whereHas('departments', fn ($q) => $q->where('department_id', $departmentId)))
            ->when($request->date, fn ($query, $date) => $query->whereDate('date', $date))
            ->when($request->search, fn ($query, $search) => $query->where('title', 'like', "%$search%"))
            ->paginate($request->limit ?? 10);
    }

    public function store($payload)
    {
        return DB::transaction(function () use ($payload) {
            $data = [
                'title' => $payload['title'],
                'date' => rollbackDate($payload['date']),
                'expire_date' => rollbackDate($payload['expire_date']),
                'status' => $payload['status'],
                'created_by' => Auth::id(),
                'description' => $payload['description'],
            ];

            if (isset($payload['attachment']) && $payload['attachment']->isValid()) {
                $file = [
                    'disk' => config('filesystems.default'),
                    'file' => FileUploadService::file($payload['attachment'], 'notice'),
                ];

                $data['attachment'] = $file ? json_encode($file) : null;
            }

            if (isset($payload['signature']) && $payload['signature']->isValid()) {
                $file = [
                    'disk' => config('filesystems.default'),
                    'file' => FileUploadService::file($payload['signature'], 'notice'),
                ];

                $data['signature'] = $file ? json_encode($file) : null;
            }

            $notice = $this->model->create($data);

            $notice->departments()->sync($payload['department_ids']);

            if (isModuleActive('SocialNotify') && $notice->status == 'active' && $payload['expire_date'] >= now()->format('Y-m-d')) {
                NotifyDepartmentJob::dispatch('notice', $payload['department_ids'], $notice);
            }

            /*
             * In-app notification for the staff a notice is addressed to.
             *
             * Separate from the SocialNotify branch above, which pushes to
             * external social channels and is a paid addon that is not installed
             * here - so until now publishing a notice told nobody anything.
             */
            if ($notice->status == 'active' && $payload['expire_date'] >= now()->format('Y-m-d')) {
                $this->notifyBroadcast(
                    $payload['department_ids'] ?? [],
                    'New notice: '.$notice->title,
                    $notice->title,
                    route('notice.index'),
                    'notice',
                );
            }

            return $notice;
        });
    }

    public function show($id)
    {
        return $this->model->with(['departments', 'createdBy'])->find($id);
    }

    public function update($payload, $id)
    {
        $notice = $this->model->find($id);

        if (! $notice) {
            throwException(_trans('common.Notice not found'));
        }

        return DB::transaction(function () use ($payload, $notice) {
            $previousStatus = $notice->status;

            $data = [
                'title' => $payload['title'],
                'date' => $payload['date'],
                'expire_date' => $payload['expire_date'],
                'status' => $payload['status'],
                'updated_by' => Auth::id(),
                'description' => $payload['description'],
            ];

            if (isset($payload['attachment']) && $payload['attachment']->isValid()) {
                $file = [
                    'disk' => config('filesystems.default'),
                    'file' => FileUploadService::file($payload['attachment'], 'notice', $notice->attachment),
                ];

                $data['attachment'] = $file ? json_encode($file) : null;
            }

            if (isset($payload['signature']) && $payload['signature']->isValid()) {
                $file = [
                    'disk' => config('filesystems.default'),
                    'file' => FileUploadService::file($payload['signature'], 'notice', $notice->signature),
                ];

                $data['signature'] = $file ? json_encode($file) : null;
            }

            $notice->update($data);

            $notice->departments()->detach();
            $notice->departments()->sync($payload['department_ids']);

            if (isModuleActive('SocialNotify') && $payload['expire_date'] >= now()->format('Y-m-d') && $previousStatus != 'active' && $payload['status'] == 'active') {
                NotifyDepartmentJob::dispatch('notice', $payload['department_ids'], $notice);
            }

            return $notice;
        });
    }

    public function delete($id)
    {
        $notice = $this->model->find($id);

        if (! $notice) {
            throwException(_trans('common.Notice not found'));
        }

        $notice->departments()->detach();

        return $notice->delete();
    }

    public function getDepartment()
    {
        return Department::select('id', 'title')
            ->where('status', 'active')
            ->orderBy('title')
            ->get();
    }

    public function downloadPDF($id)
    {
        $notice = $this->model->with(['createdBy.designation'])->findOrFail($id);
        $settings = [
            'logo' => globalSetting('logo', 'brand'),
            'address' => globalSetting('company_address', 'brand'),
            'phone' => globalSetting('company_phone', 'brand'),
            'email' => globalSetting('company_email', 'brand'),
            'company_name' => globalSetting('company_domain', 'brand'),
        ];

        $pdf = Pdf::setOptions(['isRemoteEnabled' => true])->loadView('notice.pdf', compact('notice', 'settings'));

        return $pdf->download('notice.pdf');
    }
}
