<?php

namespace App\Repositories\Leave;

use App\Models\Leave\LeaveRequest;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\FileUploadService;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\SocialNotify\Jobs\SocialNotifyJob;
use Throwable;

class LeaveRequestRepository
{
    use \App\Traits\NotifiesDecisions;

    public $status = [
        'approved' => 'success',
        'pending' => 'warning',
        'rejected' => 'destructive',
        'cancelled' => 'destructive',
        'referred' => 'warning',
    ];

    public function __construct(
        protected LeaveRequest $model,
        protected UserRepository $userRepository,
        protected LeaveAssignRepository $leaveAssignRepository,
        protected User $userModel
    ) {}

    public function store($request)
    {
        $attachments = [];

        DB::transaction(function () use ($request, $attachments) {

            $leaveFrom = $request['leave_from'];
            $leaveTo = $request['leave_to'];

            $exists = $this->model
                ->where('user_id', Auth::id())
                ->where('leave_from', $leaveFrom)
                ->where('leave_to', $leaveFrom)
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->exists();

            if ($exists) {
                throwException(_trans("common.Leave request already exists from $leaveFrom to $leaveTo."));
            }

            if (isset($request['attachment_file'])) {
                $path[] = FileUploadService::file($request['attachment_file'], 'leave_request');
                $attachments = [
                    'disk' => config('filesystems.default'),
                    'files' => $path,
                ];
            }
            $user = Auth::user();
            $leaveAssign = $this->leaveAssignRepository->model
                ->with('type')
                ->find($request['leave_assign_id']);

            $data = [
                'leave_assign_id' => $request['leave_assign_id'],
                'user_id' => $request['user_id'],
                'apply_date' => now(),
                'leave_from' => $leaveFrom,
                'leave_to' => $leaveTo,
                'days' => Carbon::parse($leaveFrom)->diffInDays(Carbon::parse($leaveTo)) + 1,
                'reason' => $request['reason'],
                'response' => null,
                'substitute_id' => $request['substitute_id'],
                'attachments' => $attachments,
                'status' => 'pending',
                'company_id' => $user->company_id,
                'branch_id' => $user->branch_id,
                'manager_id' => $user->manager_id,
                'force_paid_leave' => $leaveAssign->type->is_paid,
            ];

            $leaveRequest = $this->model->create($data);

            $this->actionLog($leaveRequest, 'Applied for Leave', "Leave request applied by {$user->name}");

            notification()->send([
                'receiver' => $user->manager_id,
                'title' => $user->name.' applied for leave.',
                'message' => 'You have a new leave request from '.$user->name.' ('.$user->employee_id.')',
                'web_redirect_url' => route('leave.request.view', $leaveRequest->id),
                'mobile_redirect_url' => 'leave_request',
            ]);

            if (isModuleActive('SocialNotify')) {
                SocialNotifyJob::dispatch('leave', Auth::user(), $leaveRequest);
            }

            return successResponse(_trans('common.Leave request created successfully.'), $leaveRequest->id);
        });
    }

    public function actionLog($model, $action, $message = '', $comment = '', $referred_to = null)
    {
        // Force JSON decode to associative array
        $history = json_decode($model->action_log, true) ?? [];

        $array = [
            'action_by' => Auth::id(),
            'referred_to' => $referred_to,
            'action_date' => now()->format('Y-m-d'),
            'action_time' => now()->format('H:i:s'),
            'action' => $action,
            'message' => $message,
            'ref_comment' => $comment,
        ];

        $history[] = $array; // Clean push

        // Remove debug dump after checking
        $model->update(['action_log' => json_encode($history)]);
    }

    public function update($request, $leaveRequest)
    {
        DB::beginTransaction();
        try {
            // Storing Old Data
            $originalData = $leaveRequest->getOriginal();
            $user = Auth::user();

            $oldOrNew['leave_from'] = $request['leave_from'] ?? $originalData['leave_from'];
            $oldOrNew['leave_to'] = $request['leave_to'] ?? $originalData['leave_to'];

            $data = [
                'leave_from' => $oldOrNew['leave_from'],
                'leave_to' => $oldOrNew['leave_to'],
                'days' => Carbon::parse($oldOrNew['leave_from'])->diffInDays(Carbon::parse($oldOrNew['leave_to'])) + 1,
                'response' => $request['response'] ?? $originalData['response'],
                'substitute_id' => $request['substitute_id'] ?? $originalData['substitute_id'],
                'attachment_file' => null,
                'status' => $request['status'],
                'referred_to' => $request['status'] == 'referred' ? $request['referred_to'] : null,
            ];

            $model = $this->model->find($leaveRequest->id);
            $updated = $model->update($data);

            // Updated Data Log Start
            $changesOnOriginalData = $model->getChanges();

            collect($changesOnOriginalData)->each(function ($newValue, $key) use ($originalData, $user, $model) {
                $oldValue = $originalData[$key] ?? 'null';
                $newValue = $newValue ?? 'null';

                $logData = false;

                switch ($key) {
                    case 'leave_from':
                        $logData = true;
                        $action = 'Start Date Changed';
                        $message = "{$user->name} changed from {$oldValue} to {$newValue}";
                        break;
                    case 'leave_to':
                        $logData = true;
                        $action = 'End Date Changed';
                        $message = "{$user->name} changed from {$oldValue} to {$newValue}";
                        break;
                    case 'status':
                        if ($newValue != 'referred') {
                            $logData = true;
                            $action = "Application {$newValue}";
                            $message = "Application {$newValue} by {$user->name}";
                        }
                        break;
                    case 'substitute_id':
                        $logData = true;
                        $action = 'Substitute Changed';
                        $message = "{$user->name} changed substitute";
                        break;
                    case 'referred_to':
                        if ($newValue != 'null') {
                            $logData = true;
                            $action = 'Referred to Next';
                            $referredTo = User::find($newValue);
                            $message = "{$user->name} referred application to {$referredTo->name}";
                        }
                        break;
                    default:
                        break;
                }

                if ($logData) {
                    $this->actionLog($model, $action, $message, @$referredTo->id);
                }
            });
            // Updated Data Log End

            if ($updated) {
                if ($request['comment']) {
                    $this->actionLog($model, 'Added Comment', "{$user->name} added comment: {$request['comment']}");
                }

                DB::commit();

                /*
                 * AFTER the commit, deliberately.
                 *
                 * The notification is dispatched to the queue, and a worker can
                 * pick it up before an enclosing transaction commits - which
                 * would have it read a leave request whose status has not
                 * changed yet, or one that never commits at all.
                 */
                $statusChanged = ($originalData['status'] ?? null) !== $model->status;

                if ($statusChanged && in_array($model->status, ['approved', 'rejected'], true)) {
                    $this->notifyDecision(
                        $model->user_id,
                        'Leave request '.($model->status === 'approved' ? 'approved' : 'not approved'),
                        $this->decisionMessage(
                            'leave request for '.formatDate($model->leave_from).' - '.formatDate($model->leave_to),
                            $model->status
                        ),
                        route('leave.request.index'),
                        'leave_request',
                    );
                }

                // A referral moves the decision to someone else; they need to
                // know it is now waiting on them.
                if ($statusChanged && $model->status === 'referred' && filled($model->referred_to)) {
                    $requester = User::find($model->user_id);

                    $this->notifyDecision(
                        $model->referred_to,
                        'Leave request referred to you',
                        'A leave request from '.($requester->name ?? 'an employee')
                            .' has been referred to you for review.',
                        route('leave.request.index'),
                        'leave_request',
                    );
                }

                return successResponse(_trans('common.Leave request updated successfully.'), $model->id);
            }
        } catch (Exception $e) {
            DB::rollBack();

            return catchHandler($e);
        }
    }

    public function getById($id)
    {
        return $this->model->findOrFail($id);
    }

    public function delete($row)
    {
        DB::beginTransaction();
        try {
            if ($row) {
                FileUploadService::delete($row->attached_files);

                $row->delete();

                DB::commit();

                return successResponse(_trans('common.Leave request deleted successfully'), $row);
            } else {
                return errorResponse(_trans('common.Your content is not found on server'), [], 404);
            }
        } catch (Throwable $e) {
            DB::rollBack();

            return catchHandler($e);
        }
    }

    public function getStatus()
    {
        return $this->status;
    }

    public function getOtherApplications($leaveRequest)
    {
        return $this->model->where('user_id', $leaveRequest->user_id)
            ->where('id', '!=', $leaveRequest->id)
            ->latest()
            ->paginate(@request()->limit ?? 10);
    }

    public function getLeaveSummary($id = null, $ignoreType = null)
    {
        $user = $id == null ? Auth::user() : $this->userModel->find($id);

        return (object) $user->leaveSummary($ignoreType);
    }

    public function getUsers($without_me = true, $without_assignee = false, $assignee_id = null)
    {
        return $this->userModel->where('status', 1)
            ->select('id', 'name', 'designation_id', 'department_id', 'branch_id', 'status')
            ->with('designation:id,title')
            ->when($without_me, function ($query) {
                return $query->where('id', '!=', Auth::id());
            })
            ->when($without_assignee, function ($query) use ($assignee_id) {
                return $query->where('id', '!=', $assignee_id);
            })
            ->companyBranchFilter()
            ->isActive()
            ->get();
    }

    public function getLogData($request, $fields = ['*'])
    {
        return $this->model->select($fields)->latest('id')
            ->with('applicant', 'type', 'referredTo')
            ->where('user_id', Auth::id())
            ->when($request->search, function ($query) use ($request) {
                $query->where('name', 'like', "%{$request->search}%");
            })
            ->when($request->status, function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->paginate($request->limit ?? 10);
    }

    public function getPaginateData($request, $fields = ['*'])
    {
        $user_id = Auth::id();

        return $this->model->select($fields)
            ->with('applicant', 'type', 'referredTo', 'applicant.designation')
            ->where(function ($q) use ($user_id) {
                $q->where('manager_id', $user_id)
                    ->orWhere('referred_to', $user_id);
            })
            ->when($request->search, function ($query) use ($request) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->whereHas('applicant', function ($q2) use ($search) {
                        $q2->where('name', 'like', "%{$search}%")
                            ->orWhereHas('designation', function ($q3) use ($search) {
                                $q3->where('title', 'like', "%{$search}%");
                            });
                    });
                });
            })
            ->when($request->status, function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->latest('id')
            ->paginate($request->limit ?? 10);
    }

    // / Till Clean up

    private function dateDiff(string $from, string $to): int
    {
        return Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1;
    }
}
