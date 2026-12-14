<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupportTicketRequest;
use App\Models\SupportTicket;
use App\Repositories\SupportTicketRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupportController extends Controller
{
    public function __construct(
        protected SupportTicketRepository $repository,
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Support Tickets');
        $data['collection'] = $this->repository->getTicketPaginateData($request);
        $data['ticketType'] = $this->repository->ticketType;
        $data['ticketPriority'] = $this->repository->ticketPriority;

        return view('support.index')->with($data);
    }

    public function self(Request $request)
    {
        $data['title'] = _trans('common.My Support Tickets');
        $data['formTitle'] = _trans('common.Create Support ticket');
        $data['collection'] = $this->repository->getPaginateData($request);
        $data['ticketType'] = $this->repository->ticketType;
        $data['ticketPriority'] = $this->repository->ticketPriority;

        if ($request->filled('id')) {
            $data['formTitle'] = _trans('common.Edit Support ticket');
            $data['supportTicket'] = $this->repository->show($request->id);
        }

        return view('support.self')->with($data);
    }

    public function ticketConversation($ticketId)
    {
        $userId = Auth::id();
        $supportTicket = $this->repository->getByCode($ticketId);

        $isViewAll = (hasPermission('support_ticket_manage') && hasPermission('support_ticket_view_all'));
        $canManage = $isViewAll || $supportTicket->assigned_id === $userId || $supportTicket->user_id === $userId;

        if (! $canManage) {
            return redirect()
                ->route('supportTicket.self')
                ->with('error', _trans('common.Unauthorized access'));
        }

        if (! $canManage) {
            return redirect()
                ->route('supportTicket.self')
                ->with('error', _trans('common.Unauthorized access'));
        }

        $data['title'] = _trans('common.Ticket Conversation');
        $data['model'] = $supportTicket;
        $data['formTitle'] = _trans('common.Create Ticket Conversation');
        $data['ticketType'] = $this->repository->ticketType;
        $data['ticketPriority'] = $this->repository->ticketPriority;
        $data['ticketStatus'] = $this->repository->ticketStatus;
        $data['employees'] = $this->repository->getEmployees();

        return view('support.conversation')->with($data);
    }

    public function store(SupportTicketRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->back()->with('success', _trans('common.Support ticket created successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $this->repository->update($request, $id);

            return redirect()->back()->with('success', _trans('common.Support ticket updated successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function ticketReplyStore(Request $request, SupportTicket $ticket)
    {
        try {
            $ticket = $this->repository->ticketReply($request, $ticket);

            return redirect()->back()->with('success', _trans('common.Support ticket replied successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function delete($id)
    {
        try {
            $this->repository->destroy($id);

            return redirect()->back()->with('success', _trans('common.Support deleted successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }
}
