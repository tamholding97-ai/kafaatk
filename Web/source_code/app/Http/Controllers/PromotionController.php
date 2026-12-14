<?php

namespace App\Http\Controllers;

use App\Http\Requests\PromotionRequest;
use App\Models\Promotion;
use App\Repositories\PromotionRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

use function redirect;
use function response;
use function view;

class PromotionController extends Controller
{
    public function __construct(
        protected PromotionRepository $repository
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $data['title'] = _trans('common.Promotion');
        $data['formTitle'] = _trans('common.Add New Promotion');
        $data['collection'] = $this->repository->getPaginateData($request);
        $data['employees'] = $this->repository->employees();
        $data['designations'] = $this->repository->designation();
        $data['departments'] = $this->repository->department();

        if ($request->filled('id')) {
            $data['formTitle'] = _trans('common.Edit Promotion');
            $data['promotion'] = $this->repository->show($request->id);
        }

        return view('promotion.index')->with($data);
    }

    public function employeeDesignation(Request $request)
    {
        $employee_id = $request->employee_id;
        $data = $this->repository->employeeDesignation($employee_id);

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PromotionRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('promotion.index')->with('success', _trans('common.Created Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PromotionRequest $request, Promotion $promotion)
    {
        try {
            $this->repository->update($request->validated(), $promotion);

            return redirect()->route('promotion.index')->with('success', _trans('common.Updated Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Promotion $promotion)
    {
        try {
            $this->repository->delete($promotion);

            return redirect()->route('promotion.index')->with('success', _trans('common.Deleted Successfully'));
        } catch (Exception $e) {
            Log::error($e->getMessage());

            return redirect()->back()->with('error', _trans('common.Something went wrong'));
        }
    }
}
