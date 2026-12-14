<?php

namespace App\Repositories;

use App\Models\ExpenseClaim;
use App\Services\FileUploadService;
use Illuminate\Support\Facades\Auth;

class ExpenseClaimRepository
{
    use \App\Traits\NotifiesDecisions;

    public function __construct(
        protected ExpenseClaim $model,
    ) {}

    public function getMyPaginateData($request, $fields = ['*'])
    {
        $query = $this->model->where('user_id', Auth::id())->select($fields);

        if ($request->title) {
            $query->where('title', 'like', '%'.$request->title.'%');
        }

        if ($request->category) {
            $query->where('category', $request->category);
        }

        if ($request->payment_method) {
            $query->where('payment_method', $request->payment_method);
        }

        return $query->latest()->paginate($request->limit ?? 10);
    }

    public function getPaginateData($request, $fields = ['*'])
    {
        $query = $this->model->with('user:id,name,image,employee_id,department_id', 'user.department:id,title')->select($fields);

        if ($request->title) {
            $query->where('title', 'like', '%'.$request->title.'%');
        }

        if ($request->category) {
            $query->where('category', $request->category);
        }

        if ($request->payment_method) {
            $query->where('payment_method', $request->payment_method);
        }

        return $query->latest()->paginate($request->limit ?? 10);
    }

    public function show($id)
    {
        return $this->model->find($id);
    }

    public function store($payload)
    {
        $payload['user_id'] = Auth::id();

        if (isset($payload['attachment_file']) && $payload['attachment_file']->isValid()) {
            $file = [
                'disk' => config('filesystems.default'),
                'file' => FileUploadService::file($payload['attachment_file'], 'expenseClaim'),
            ];
            $payload['attachments'] = $file ? json_encode($file) : null;
        }

        return $this->model->create($payload);
    }

    public function update($request, $id)
    {
        $expense = $this->model->findOrFail($id);

        $data = $request->only([
            'title',
            'category',
            'date',
            'amount',
            'description',
            'payment_method',
            'status',
        ]);

        if ($request->attachment_file) {
            $file = [
                'disk' => config('filesystems.default'),
                'file' => FileUploadService::file($request->attachment_file, 'expenseClaim'),
            ];
            $data['attachments'] = $file ? json_encode($file) : null;

            if ($expense->attachments) {
                FileUploadService::delete($expense->attachments);
            }
        }

        $wasStatus = $expense->getOriginal('status');

        $expense->update($data);

        // Only when a decision was actually made. Editing the amount on a claim
        // must not fire "your claim was approved" again.
        if ($wasStatus !== $expense->status
            && in_array($expense->status, ['approved', 'rejected'], true)) {
            $this->notifyDecision(
                $expense->user_id,
                'Expense claim '.($expense->status === 'approved' ? 'approved' : 'not approved'),
                $this->decisionMessage(
                    'expense claim'.($expense->title ? ' "'.$expense->title.'"' : ''),
                    $expense->status
                ),
                route('expense-claim.index'),
                'expense_claim',
            );
        }

        return $expense;
    }

    public function destroy($id)
    {
        $expense = $this->model->query()->find($id);

        if ($expense->attachments != null) {
            FileUploadService::delete($expense->attachments);

            return $expense->delete();
        } else {
            return $expense->delete();
        }

        return false;
    }
}
