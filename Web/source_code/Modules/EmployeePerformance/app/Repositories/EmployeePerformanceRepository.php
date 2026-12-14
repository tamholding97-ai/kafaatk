<?php

namespace Modules\EmployeePerformance\Repositories;

use Illuminate\Support\Facades\Auth;
use Modules\EmployeePerformance\Models\Performance;

class EmployeePerformanceRepository
{
    use \App\Traits\NotifiesDecisions;

    public function __construct(
        protected Performance $model
    ) {}

    public function getPaginateData($request, $fields = ['*'])
    {
        return $this->model::select($fields)->latest('id')
            ->when($request->search, function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('employment_status', 'like', '%'.$request->search.'%')
                        ->orWhere('overall_performance', 'like', '%'.$request->search.'%');
                });
            })
            ->paginate($request->limit ?? 10);
    }

    public function store($request)
    {
        $request['created_by'] = Auth::id();

        $performance = $this->model->create($request);

        $this->notifyDecision(
            $request['user_id'] ?? null,
            'Your performance review is available',
            'A performance review has been recorded for you.',
            route('employee-performance.index'),
            'performance',
        );

        return $performance;

    }

    public function show($id)
    {
        return $this->model->findOrFail($id);
    }

    public function update($id, $request)
    {
        $request['updated_by'] = Auth::id();
        $performance = $this->model->findOrFail($id);
        $performance->update($request);

        return $performance;
    }

    public function destroy($id)
    {
        $performance = $this->model->findOrFail($id);
        $performance->delete();

        return $performance;
    }
}
