<?php

namespace App\Http\Controllers;

use App\Http\Requests\HolidayRequest;
use App\Repositories\HolidayRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class HolidayController extends Controller
{
    public function __construct(
        protected HolidayRepository $repository
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Holidays');
        $data['formTitle'] = _trans('common.Add New Holiday');
        $data['collection'] = $this->repository->getPaginateData($request);
        $data['departments'] = $this->repository->getDepartments();

        if ($request->filled('id')) {
            $data['formTitle'] = _trans('common.Edit Holiday');
            $data['holiday'] = $this->repository->show($request->id);
        }

        return view('holiday.index')->with($data);
    }

    public function store(HolidayRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('holiday.index')->with('success', _trans('common.Created Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    public function update(HolidayRequest $request, $id)
    {
        try {
            $this->repository->update($request->validated(), $id);

            return redirect()->route('holiday.index')->with('success', _trans('common.Updated Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    public function destroy($id)
    {
        try {
            $this->repository->delete($id);

            return redirect()->route('holiday.index')->with('success', _trans('common.Deleted Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }
}
