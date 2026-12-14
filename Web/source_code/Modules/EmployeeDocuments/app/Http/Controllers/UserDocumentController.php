<?php

namespace Modules\EmployeeDocuments\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\EmployeeDocuments\Http\Requests\DocumentRequestRequest;
use Modules\EmployeeDocuments\Http\Requests\DocumentTypeRequest;
use Modules\EmployeeDocuments\Http\Requests\UserDocumentApproveRequest;
use Modules\EmployeeDocuments\Repositories\UserDocumentRepository;
use Throwable;

class UserDocumentController extends Controller
{
    public function __construct(
        protected UserDocumentRepository $repository,
    ) {}

    public function types(Request $request)
    {
        $data['title'] = _trans('common.Document Types');
        $data['collections'] = $this->repository->getDocumentTypes($request);

        return view('employeedocuments::user_document_types.index', compact('data'));
    }

    public function typeCreate()
    {
        $data['title'] = _trans('common.Add Document Type');

        return view('employeedocuments::user_document_types.create', compact('data'));
    }

    public function typeStore(DocumentTypeRequest $request)
    {
        try {
            $this->repository->store($request->all());

            return redirect()->route('documents.types.index')->with('success', _trans('common.Document type created successfully'));
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }

    public function typeEdit($id)
    {
        $data['title'] = _trans('common.Edit Document Type');
        $data['documentType'] = $this->repository->show($id);

        return view('employeedocuments::user_document_types.edit', compact('data'));
    }

    public function typeUpdate(DocumentTypeRequest $request, $id)
    {
        try {
            $this->repository->update($request->validated(), $id);

            return redirect()->route('documents.types.index')->with('success', _trans('common.Document type updated successfully'));
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }

    public function typeDelete($id)
    {
        try {
            $this->repository->destroy($id);

            return redirect()->route('documents.types.index')->with('success', _trans('common.Document type deleted successfully'));
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }

    // ============================================
    // DOCUMENT REQUESTS - Request lifecycle methods
    // ============================================

    public function documentRequest(Request $request)
    {
        $data['title'] = _trans('common.Document Request');
        $data['items'] = $this->repository->getDocumentRequest($request);

        return view('employeedocuments::user_documents.request.index', compact('data'));
    }

    public function followupDocumentRequest(Request $request)
    {
        $data['title'] = _trans('common.Followup Document Request');
        $data['items'] = $this->repository->getFollowupDocumentRequest($request);

        return view('employeedocuments::user_documents.request.followup', compact('data'));
    }

    public function documentRequestGetTemplate(Request $request)
    {
        $documentType = $this->repository->show($request->document_type_id);

        return response()->json([
            'status' => 'success',
            'request_template' => $documentType->request_template,
        ]);
    }

    public function documentRequestCreate()
    {
        $data['title'] = _trans('common.Document Request Create');
        $data['types'] = $this->repository->getUserDocumentType();
        $data['informed_to'] = $this->repository->getActiveUser();

        return view('employeedocuments::user_documents.request.create', compact('data'));
    }

    public function documentRequestStore(DocumentRequestRequest $request)
    {
        try {
            $this->repository->requestStore($request->validated());

            return redirect()->route('document-request.index')->with('success', _trans('common.Document request updated successfully'));
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }

    public function documentRequestEdit($id)
    {
        $data['title'] = 'Document Request Edit';
        $data['types'] = $this->repository->getUserDocumentType();
        $data['informed_to'] = $this->repository->getActiveUser();
        $data['edit'] = $this->repository->showRequest($id);

        return view('employeedocuments::user_documents.request.edit', compact('data'));
    }

    public function documentRequestUpdate(DocumentRequestRequest $request, $id)
    {
        try {
            $this->repository->requestUpdate($request, $id);

            return redirect()->route('document-request.index')->with('success', _trans('common.Document request created successfully'));
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }

    public function documentRequestDestroy($id)
    {
        try {
            $this->repository->destroyRequest($id);

            return redirect()->route('document-request.index')->with('success', _trans('common.Document request deleted successfully'));
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }

    public function documentRequestApproveForm($id)
    {
        $data['title'] = 'Document Request';
        $data['document'] = $this->repository->showRequest($id);
        $data['authorized_persons'] = $this->repository->getActiveUser();

        return view('employeedocuments::user_documents.request.approveForm', compact('data'));
    }

    public function documentRequestApproveStore(UserDocumentApproveRequest $request)
    {
        try {
            $this->repository->requestApprove($request->validated());

            return redirect()->route('document-request.index')->with('success', _trans('common.Document request updated successfully'));
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }

    public function documentRequestDownload($id)
    {
        return $this->repository->download($id);
    }
}
