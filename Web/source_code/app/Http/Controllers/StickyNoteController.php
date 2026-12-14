<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStickyNoteRequest;
use App\Repositories\StickyNoteRepository;
use Exception;
use Illuminate\Http\Request;

class StickyNoteController extends Controller
{
    public function __construct(
        protected StickyNoteRepository $repository
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Sticky Notes');
        $data['formTitle'] = _trans('common.Create Sticky Note');
        $data['collection'] = $this->repository->getPaginateData($request);

        if ($request->filled('id')) {
            $data['formTitle'] = _trans('common.Edit Sticky Note');
            $data['note'] = $this->repository->show($request->get('id'));
        }

        return view('sticky-note.index')->with($data);
    }

    public function store(StoreStickyNoteRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('sticky-note.index')->with(['success' => _trans('common.Sticky note created successfully')]);
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }

    public function update(StoreStickyNoteRequest $request, $id)
    {
        try {
            $this->repository->update($id, $request->validated());

            return redirect()->route('sticky-note.index')->with(['success' => _trans('common.Sticky note updated successfully')]);
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }

    public function destroy($id)
    {
        try {
            $this->repository->destroy($id);

            return redirect()->route('sticky-note.index')->with(['success' => _trans('common.Sticky note deleted successfully')]);
        } catch (Exception $exception) {
            return catchHandler($exception);
        }
    }
}
