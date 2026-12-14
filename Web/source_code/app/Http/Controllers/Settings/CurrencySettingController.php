<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\CurrencyRequest;
use App\Repositories\Settings\CurrencyRepository;
use Exception;
use Illuminate\Http\Request;

class CurrencySettingController extends Controller
{
    public function __construct(
        protected CurrencyRepository $repository
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Currencies');
        $data['formTitle'] = _trans('common.Add new Currency');
        $data['collection'] = $this->repository->getPaginateData($request);
        if ($request->filled('id')) {
            $data['formTitle'] = _trans('common.Edit Currency');
            $data['currency'] = $this->repository->show($request->id);
        }

        return view('currency.index')->with($data);
    }

    public function store(CurrencyRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('settings.currencies.index')->with('success', _trans('common.Record Added Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function update(CurrencyRequest $request, $id)
    {
        try {
            $this->repository->update($request->validated(), $id);

            return redirect()->route('settings.currencies.index')->with('success', _trans('common.Record Updated Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function destroy($id)
    {
        try {
            $this->repository->destroy($id);

            return redirect()->route('settings.currencies.index')->with('success', _trans('common.Record Deleted Successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }
}
