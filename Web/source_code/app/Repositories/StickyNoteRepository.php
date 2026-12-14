<?php

namespace App\Repositories;

use App\Models\StickyNote;
use Illuminate\Support\Facades\Auth;

class StickyNoteRepository
{
    public function __construct(
        protected StickyNote $model
    ) {}

    public function getPaginateData($request, $fields = ['*'])
    {
        $query = $this->model->query();

        $query->where('user_id', Auth::id());

        if (! empty($request->search)) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', "%{$request->search}%")
                    ->orWhere('content', 'like', "%{$request->search}%");
            });
        }

        if (! empty($request->date)) {
            $query->whereDate('created_at', $request->date);
        }

        if (! empty($request->priority)) {
            $query->where('priority', $request->priority);
        }

        return $query->latest('id')->paginate($request->limit ?? 9, $fields);
    }

    public function show($id)
    {
        return $this->model->where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();
    }

    public function store($request)
    {
        $request['user_id'] = Auth::id();

        return $this->model->create($request);
    }

    public function update($id, $request)
    {
        $note = $this->model->findOrFail($id);
        $note->update($request);

        return $note;
    }

    public function destroy($id)
    {
        $note = $this->model->findOrFail($id);

        return $note->delete();
    }
}
