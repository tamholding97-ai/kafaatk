<?php

namespace App\Http\Controllers;

use App\Http\Requests\NoticeRequest;
use App\Repositories\NoticeRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class NoticeController extends Controller
{
    protected $repository;

    public function __construct(NoticeRepository $repository)
    {
        $this->repository = $repository;
    }

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Notices');
        $data['formTitle'] = _trans('common.Add New Notice');
        $data['collection'] = $this->repository->getPaginateData($request);
        $data['departments'] = $this->repository->getDepartment();

        if ($request->filled('id')) {
            $data['formTitle'] = _trans('common.Edit Notice');
            $data['notice'] = $this->repository->show($request->id);
        }

        return view('notice.index')->with($data);
    }

    public function store(NoticeRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('notice.index')->with('success', _trans('common.Created Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    public function show($id)
    {
        $data['title'] = _trans('common.Notice view');
        $data['notice'] = $this->repository->show($id);

        return view('notice.show')->with($data);
    }

    public function update(NoticeRequest $request, $id)
    {
        try {
            $this->repository->update($request->validated(), $id);

            return redirect()->route('notice.index')->with('success', _trans('common.Updated Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    public function delete($id)
    {
        try {
            $this->repository->delete($id);

            return redirect()->route('notice.index')->with('success', _trans('common.Deleted Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    public function downloadPDF($id)
    {
        try {
            return $this->repository->downloadPDF($id);
        } catch (Exception $e) {
            Log::error($e->getMessage());
        }
    }
}
