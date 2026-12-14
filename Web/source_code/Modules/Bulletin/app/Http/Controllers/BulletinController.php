<?php

namespace Modules\Bulletin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Repositories\DepartmentRepository;
use Illuminate\Http\Request;
use Modules\Bulletin\Http\Requests\BulletinRequest;
use Modules\Bulletin\Repositories\BulletinRepository;
use Throwable;

class BulletinController extends Controller
{
    public function __construct(
        protected BulletinRepository $repository,
        protected DepartmentRepository $departmentRepository
    ) {}

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $data['title'] = _trans('common.Bulletins');
        $data['formTitle'] = _trans('common.Add New Bulletin');
        $data['collections'] = $this->repository->getPaginateData($request);

        return view('bulletin::index', compact('data'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $data['title'] = _trans('common.Bulletin Create');
        $data['departments'] = $this->departmentRepository->getAll();

        return view('bulletin::create', compact('data'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return \Illuminate\Http\Response
     *
     * @throws \Throwable
     */
    public function store(BulletinRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('bulletins.index')->with('success', _trans('common.Bulletin created successfully'));
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $data['title'] = _trans('common.Bulletin Edit');
        $data['departments'] = $this->departmentRepository->getAll();
        $data['bulletin'] = $this->repository->show($id);

        return view('bulletin::edit', compact('data'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     *
     * @throws \Throwable
     */
    public function update(BulletinRequest $request, $id)
    {
        try {
            $this->repository->update($id, $request->validated());

            return redirect()->route('bulletins.index')->with('success', _trans('common.Bulletin updated successfully'));
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     *
     * @throws \Throwable
     */
    public function destroy($id)
    {
        try {
            $this->repository->destroy($id);

            return redirect()->back()->with('success', _trans('common.Bulletin deleted successfully'));
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }
}
