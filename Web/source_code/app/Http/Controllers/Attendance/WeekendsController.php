<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\WeekendRequest;
use App\Repositories\WeekendsRepository;
use Exception;
use Illuminate\Http\Request;

class WeekendsController extends Controller
{
    public function __construct(
        protected WeekendsRepository $repository
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Weekend list');
        $data['collection'] = $this->repository->index($request);

        if ($request->filled('id')) {
            $data['formTitle'] = _trans('common.Update Weekend');
            $data['weekend'] = $this->repository->show($request->id);
        }

        return view('weekend.index')->with($data);
    }

    public function update(WeekendRequest $request, $id)
    {
        try {

            $this->repository->update($request->validated(), $id);

            return redirect()->route('weekendSetup.index')->with('success', _trans('common.Weekend updated successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }
}
