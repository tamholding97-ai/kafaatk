<?php

namespace Modules\Bulletin\Repositories;

use Illuminate\Support\Facades\Auth;
use Modules\Bulletin\Models\Bulletin;

class BulletinRepository
{
    use \App\Traits\NotifiesDecisions;

    public function __construct(
        protected Bulletin $model,
    ) {}

    public function getPaginateData($request)
    {
        return $this->model::query()
            ->when(request('search'), fn ($q) => $q->where('title', 'like', '%'.$request->search.'%'))
            ->orderBy('id', 'desc')
            ->paginate($request->limit ?? 10);
    }

    public function store($request)
    {
        $request['start_at'] = rollbackDate($request['start_at'].' 00:00:00');
        $request['end_at'] = rollbackDate($request['end_at'].' 23:59:59');
        $request['department_id'] = $request['target_type'] == 'all' ? null : $request['department_id'];
        $request['created_by'] = Auth::id();
        $request['department_id'] = ! blank($request['department_id']) ? $request['department_id'] : null;

        $bulletin = $this->model->create($request);

        // department_id null = every employee (target_type 'all' above).
        $this->notifyBroadcast(
            $request['department_id'] ? [$request['department_id']] : [],
            'New bulletin: '.($bulletin->title ?? ''),
            (string) ($bulletin->title ?? 'A new bulletin has been posted.'),
            route('bulletins.index'),
            'bulletin',
        );

        return $bulletin;
    }

    public function show($id)
    {
        return $this->model::findOrFail($id);
    }

    public function update($id, $request)
    {
        $bulletin = $this->model->findOrFail($id);
        $request['start_at'] = rollbackDate($request['start_at'].' 00:00:00');
        $request['end_at'] = rollbackDate($request['end_at'].' 23:59:59');
        $request['updated_by'] = Auth::id();
        $request['department_id'] = ! blank($request['department_id']) ? $request['department_id'] : null;

        $bulletin->update($request);

        return $bulletin;
    }

    public function destroy($id)
    {
        $bulletin = $this->model->findOrFail($id);

        return $bulletin->delete();
    }
}
