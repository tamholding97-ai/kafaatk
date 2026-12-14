<?php

namespace Modules\EmployeeDocuments\Repositories;

use App\Facades\Pdf;
use App\Models\Setting\BrandSetting;
use App\Models\User;
use App\Services\FileUploadService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\EmployeeDocuments\Models\UserDocumentRequest;
use Modules\EmployeeDocuments\Models\UserDocumentType;

use function Symfony\Component\Clock\now;

class UserDocumentRepository
{
    public function __construct(
        protected UserDocumentType $model,
        protected UserDocumentRequest $userDocumentRequestmodel,
        protected User $userModel,
    ) {}

    public function getDocumentTypes($request, $fields = ['*'])
    {
        return $this->model->select($fields)->latest('id')
            ->when($request->search, function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('name', 'like', '%'.$request->search.'%');
                });
            })
            ->when($request->status, function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->paginate($request->limit ?? 10);
    }

    public function store($request)
    {
        $request['created_by'] = Auth::id();

        return $this->model->create($request);
    }

    public function destroy($id)
    {
        $document = $this->model->findOrFail($id);

        return $document->delete();
    }

    // ============================================
    // DOCUMENT REQUESTS - Request lifecycle methods
    // ============================================

    public function getUserDocumentType()
    {
        return $this->model->select('id', 'name', 'request_template')->where('status', 'active')->get();
    }

    public function getActiveUser()
    {
        return $this->userModel->isActive()->with('designation', 'department')->companyBranchFilter()->get();
    }

    public function show($id)
    {
        return $this->model->findOrFail($id);
    }

    public function requestStore($payload)
    {
        return DB::transaction(function () use ($payload) {
            $payload['user_id'] = Auth::id();
            $payload['request_by'] = Auth::id();
            $payload['created_by'] = Auth::id();
            $payload['request_date'] = now();
            $payload['informed_to'] = Auth::user()->manager_id;

            if (isset($payload['request_description'])) {
                $user = $this->userModel->with(['department', 'designation', 'company', 'salaryConfig', 'personalDocument'])
                    ->findOrFail(Auth::id());
                $payload['request_description'] = $this->replaceTemplateVariables($payload['request_description'], $user);
            }

            if (isset($payload['request_file']) && $payload['request_file']->isValid()) {
                $file = [
                    'disk' => config('filesystems.default'),
                    'file' => FileUploadService::file($payload['request_file'], 'user_document_request_file'),
                ];
                $payload['request_file'] = $file ? json_encode($file) : null;
            }

            $userDocumentRequest = $this->userDocumentRequestmodel->create($payload);

            if (function_exists('isModuleActive') && isModuleActive('Notification') && ! empty($userDocumentRequest->informed_to)) {
                try {
                    if (Auth::user()->manager_id) {
                        $userDocumentRequest->load(['userDocumentType', 'user']);

                        $documentTypeName = $userDocumentRequest->userDocumentType->name ?? 'Document';
                        $requestUser = $userDocumentRequest->user;

                        notification()->send([
                            'receiver' => Auth::user()->manager_id,
                            'title' => 'New Document Request',
                            'message' => 'A new <b class="text-primary">'.$documentTypeName.'</b> document request has been submitted by <span class="text-dark">'
                                .$requestUser->name.' ['.$requestUser->employee_id.']</span> for your review.',
                            'web_redirect_url' => route('document-request.approve.form', $userDocumentRequest->id),
                            'mobile_redirect_url' => 'document',
                        ]);
                    }
                } catch (\Exception $e) {
                    Log::error('Failed to send notification: '.$e->getMessage());
                }
            }

            return $userDocumentRequest;
        });
    }

    public function showRequest($id)
    {
        return $this->userDocumentRequestmodel->findOrFail($id);
    }

    public function requestUpdate($request, $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $documentRequest = $this->userDocumentRequestmodel->findOrFail($id);

            $data = $request->validated();
            $data['updated_by'] = Auth::id();

            // Replace variables in request_description
            if (isset($data['request_description'])) {
                $user = $this->userModel->with(['department', 'designation', 'company', 'salaryConfig', 'personalDocument'])
                    ->findOrFail($documentRequest->user_id);
                $data['request_description'] = $this->replaceTemplateVariables($data['request_description'], $user);
            }

            if ($request->hasFile('request_file') && $request->file('request_file')->isValid()) {
                $uploadedFile = FileUploadService::file($request->file('request_file'), 'user_document_request_file');

                $data['request_file'] = json_encode([
                    'disk' => config('filesystems.default'),
                    'file' => $uploadedFile,
                ]);
            }

            $documentRequest->update($data);

            // Send notification to manager if notification module is active
            if (function_exists('isModuleActive') && isModuleActive('Notification') && ! empty($documentRequest->informed_to)) {
                try {
                    if ($documentRequest->informed_to) {
                        $documentRequest->load(['userDocumentType', 'user']);

                        $documentTypeName = $documentRequest->userDocumentType->name ?? 'Document';
                        $requestUser = $documentRequest->user;

                        notification()->send([
                            'receiver' => $documentRequest->informed_to,
                            'title' => 'Document Request Updated',
                            'message' => 'The <b class="text-primary">'.$documentTypeName.'</b> document request submitted by <span class="text-dark">'
                                .$requestUser->name.' ['.$requestUser->employee_id.']</span> has been <b class="text-info">updated</b> and requires your review.',
                            'web_redirect_url' => route('document-request.approve.form', $documentRequest->id),
                            'mobile_redirect_url' => 'document',
                        ]);
                    }
                } catch (\Exception $e) {
                    Log::error('Failed to send notification: '.$e->getMessage());
                }
            }

            return $documentRequest;
        });
    }

    public function update($request, $id)
    {
        $document = $this->model->findOrFail($id);
        $request['updated_by'] = Auth::id();

        return $document->update($request);
    }

    public function requestApprove($payload)
    {
        return DB::transaction(function () use ($payload) {
            $userDocumentRequest = $this->userDocumentRequestmodel->findOrFail($payload['document_request_id']);

            $payload['response_by'] = Auth::id();
            $payload['response_date'] = now();
            $payload['updated_by'] = Auth::id();

            if (isset($payload['official_seal']) && is_object($payload['official_seal']) && method_exists($payload['official_seal'], 'isValid') && $payload['official_seal']->isValid()) {
                $uploadedFile = FileUploadService::file($payload['official_seal'], 'user_document_official_seal');
                $payload['official_seal'] = $uploadedFile ? json_encode([
                    'disk' => config('filesystems.default'),
                    'file' => $uploadedFile,
                ]) : null;
            }

            if ($payload['status'] == 'approved') {
                $payload['approved_by'] = Auth::id();
                $payload['approved_at'] = now();
                $payload['rejected_by'] = null;
                $payload['rejected_at'] = null;
                $payload['authorized_person'] = $payload['authorized_person'];
            } elseif ($payload['status'] == 'rejected') {
                $payload['rejected_by'] = Auth::id();
                $payload['rejected_at'] = now();
                $payload['approved_by'] = null;
                $payload['approved_at'] = null;
                $payload['authorized_person'] = $payload['authorized_person'];
            } elseif ($payload['status'] == 'forward') {
                $payload['forward_person'] = $payload['forward_person'];
                $payload['approved_by'] = null;
                $payload['approved_at'] = null;
                $payload['rejected_by'] = null;
                $payload['rejected_at'] = null;
                $payload['authorized_person'] = null;
                $payload['note'] = $payload['note'];
            }

            $userDocumentRequest->update($payload);
            $userDocumentRequest->refresh();

            // Send notifications based on status
            if (function_exists('isModuleActive') && isModuleActive('Notification')) {
                try {
                    $userDocumentRequest->load(['userDocumentType', 'user']);

                    $documentTypeName = $userDocumentRequest->userDocumentType->name ?? 'Document';
                    $requestUser = $userDocumentRequest->user;

                    if ($payload['status'] == 'forward') {
                        if (! empty($payload['forward_person'])) {
                            notification()->send([
                                'receiver' => $payload['forward_person'],
                                'title' => 'Document Request Forwarded',
                                'message' => 'The <b class="text-primary">'.$documentTypeName.'</b> document request submitted by <span class="text-dark">'
                                    .$requestUser->name.' ['.$requestUser->employee_id.']</span> has been <b class="text-info">forwarded</b> to you for review.',
                                'web_redirect_url' => route('document-request.approve.form', $userDocumentRequest->id),
                                'mobile_redirect_url' => 'document',
                            ]);
                        }
                    } elseif ($payload['status'] == 'approved') {
                        if (! empty($userDocumentRequest->user_id)) {
                            notification()->send([
                                'receiver' => $userDocumentRequest->user_id,
                                'title' => 'Document Request Approved',
                                'message' => 'Your <b class="text-primary">'.$documentTypeName.'</b> document request has been <b class="text-success">approved</b>.',
                                'web_redirect_url' => route('document-request.index'),
                                'mobile_redirect_url' => 'document',
                            ]);
                        }
                    } elseif ($payload['status'] == 'rejected') {
                        if (! empty($userDocumentRequest->user_id)) {
                            notification()->send([
                                'receiver' => $userDocumentRequest->user_id,
                                'title' => 'Document Request Rejected',
                                'message' => 'Your <b class="text-primary">'.$documentTypeName.'</b> document request has been <b class="text-danger">rejected</b>.',
                                'web_redirect_url' => route('document-request.index'),
                                'mobile_redirect_url' => 'document',
                            ]);
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Failed to send notification: '.$e->getMessage());
                }
            }

            return $userDocumentRequest;
        });
    }

    public function destroyRequest($id)
    {
        return $this->userDocumentRequestmodel->findOrFail($id)->delete();
    }

    public function getDocumentRequest($request, $fields = ['*'])
    {
        $query = $this->userDocumentRequestmodel->select($fields)
            ->with([
                'user:id,name,employee_id',
                'userDocumentType:id,name',
                'informedTo:id,name',
            ])
            ->where('request_by', Auth::id())
            ->latest('id')
            ->when($request->search, function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->whereHas('user', function ($userQuery) use ($request) {
                        $userQuery->where('name', 'like', '%'.$request->search.'%');
                    })
                        ->orWhereHas('userDocumentType', function ($typeQuery) use ($request) {
                            $typeQuery->where('name', 'like', '%'.$request->search.'%');
                        });
                });
            });

        return $query->paginate($request->limit ?? 10);
    }

    public function getFollowupDocumentRequest($request, $fields = ['*'])
    {
        $authId = Auth::id();

        $query = $this->userDocumentRequestmodel
            ->select($fields)
            ->with([
                'user:id,name,employee_id',
                'userDocumentType:id,name',
                'informedTo:id,name',
            ])
            ->where(function ($q) use ($authId) {
                $q->where('informed_to', $authId)
                    ->orWhere('authorized_person', $authId)
                    ->orWhere('forward_person', $authId)
                    ->orWhere('response_by', $authId);
            })
            ->when($request->search, function ($q) use ($request) {
                $search = '%'.$request->search.'%';

                $q->where(function ($inner) use ($search) {
                    $inner->whereHas('user', function ($u) use ($search) {
                        $u->where('name', 'like', $search);
                    })
                        ->orWhereHas('userDocumentType', function ($dt) use ($search) {
                            $dt->where('name', 'like', $search);
                        });
                });
            })
            ->latest('id');

        return $query->paginate($request->limit ?? 10);
    }

    /**
     * Replace template variables in request description with actual user values
     *
     * @param  string  $content
     * @param  User  $user
     * @return string
     */
    protected function replaceTemplateVariables($content, $user)
    {
        if (! $user->relationLoaded('department')) {
            $user->load('department');
        }
        if (! $user->relationLoaded('designation')) {
            $user->load('designation');
        }
        if (! $user->relationLoaded('company')) {
            $user->load('company');
        }
        if (! $user->relationLoaded('salaryConfig')) {
            $user->load('salaryConfig');
        }
        if (! $user->relationLoaded('personalDocument')) {
            $user->load('personalDocument');
        }

        $joiningDate = $user->salaryConfig?->joining_date
            ? Carbon::parse($user->salaryConfig->joining_date)->format('Y-m-d')
            : '';

        $salary = $user->salaryConfig?->gross_salary
            ?? $user->salaryConfig?->basic_salary
            ?? '';

        $replacements = [
            '$date' => Carbon::now()->format('Y-m-d'),
            '$name' => $user->name ?? '',
            '$employee_id' => $user->employee_id ?? '',
            '$passport_no' => $user->personalDocument?->passport_number ?? '',
            '$email' => $user->email ?? '',
            '$phone' => $user->phone ?? '',
            '$designation' => $user->designation?->title ?? '',
            '$department' => $user->department?->title ?? '',
            '$company_name' => $user->company?->name ?? '',
            '$joining_date' => $joiningDate,
            '$date_of_joining' => $joiningDate,
            '$salary' => $salary ? number_format($salary, 2) : '',
        ];

        foreach ($replacements as $variable => $value) {
            $content = str_replace($variable, $value, $content);
        }

        return $content;
    }

    public function download($id)
    {
        $document = $this->userDocumentRequestmodel->with([
            'userDocumentType',
            'requestBy.designation',
            'requestBy.department',
            'responseBy.designation',
            'responseBy.department',
            'authorizedPerson.designation',
            'authorizedPerson.company',
            'approvedBy.designation',
            'rejectedBy.designation',
        ])->findOrFail($id);

        // Convert logo to base64 for PDF embedding
        $logoBase64 = null;
        $logoSetting = BrandSetting::where('key', 'logo')->first();
        if ($logoSetting && $logoSetting->value) {
            $logoData = is_string($logoSetting->value) ? json_decode($logoSetting->value, true) : $logoSetting->value;
            if (is_array($logoData) && isset($logoData['disk'], $logoData['files']) && is_array($logoData['files']) && ! empty($logoData['files'])) {
                $logoPath = Storage::disk($logoData['disk'])->path($logoData['files'][0]);
                if (file_exists($logoPath)) {
                    $type = pathinfo($logoPath, PATHINFO_EXTENSION);
                    $data = file_get_contents($logoPath);
                    $logoBase64 = 'data:image/'.$type.';base64,'.base64_encode($data);
                }
            }
        }

        // Fallback to URL if base64 conversion failed
        if (! $logoBase64) {
            $logoBase64 = globalSetting('logo', 'brand');
        }

        $settings = [
            'logo' => $logoBase64 ?: globalSetting('logo', 'brand'),
            'address' => globalSetting('company_address', 'brand'),
            'phone' => globalSetting('company_phone', 'brand'),
            'email' => globalSetting('company_email', 'brand'),
            'company_name' => globalSetting('company_domain', 'brand'),
        ];

        $data = [
            'userDocumentRequest' => $document,
        ];

        $pdf = Pdf::setOptions(['isRemoteEnabled' => true])->loadView('employeedocuments::user_documents.request.approvePdf', compact('data', 'settings'));

        $fileName = ($document->userDocumentType->name ?? 'document').'_'.date('Y-m-d').'.pdf';

        return $pdf->download($fileName);
    }
}
