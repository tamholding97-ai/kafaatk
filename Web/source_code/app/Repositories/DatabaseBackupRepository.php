<?php

namespace App\Repositories;

use App\Models\DatabaseBackup;

class DatabaseBackupRepository
{
    public function __construct(
        protected DatabaseBackup $model
    ) {}

    public function getPaginateData($request, $fields = ['*'])
    {
        return $this->model
            ->select($fields)
            ->orderBy('id', 'desc')
            ->paginate($request->limit ?? 10);
    }

    public function store($payload)
    {
        return $this->model->create($payload);
    }

    public function show($id)
    {
        return $this->model->find($id);
    }

    public function update($id, $payload)
    {
        $backup = $this->model->find($id);
        if (! $backup) {
            throwException(_trans('common.Backup not found'));
        }

        return $backup->update($payload);
    }

    public function destroy($id)
    {
        $backup = $this->model->find($id);
        if (! $backup) {
            throwException(_trans('common.Backup not found'));
        }

        if (file_exists($backup->file_path)) {
            @unlink($backup->file_path);
        }

        return $backup->delete();
    }
}
