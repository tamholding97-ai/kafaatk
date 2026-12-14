<?php

namespace App\Repositories;

use App\Models\SupportTicket;
use App\Models\TicketReply;
use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class SupportTicketRepository
{
    public $ticketType = ['issue', 'request', 'query', 'other'];

    public $ticketPriority = ['high', 'medium', 'low'];

    public $ticketStatus = ['open', 'in_progress', 'resolved', 'closed'];

    public function __construct(
        protected SupportTicket $model,
        protected TicketReply $ticketReply,
        protected User $userModel
    ) {}

    public function getTicketPaginateData($request, $fields = ['*'])
    {
        $query = $this->model->with(['user:id,name,image']);

        $query->when($request->date, function (Builder $builder) use ($request) {
            $date = explode(' - ', $request->date);

            return $builder->whereBetween('date', [$date[0], $date[1]]);
        })->when($request->status, function (Builder $builder) use ($request) {
            return $builder->where('status', $request->status);
        })->when($request->priority, function (Builder $builder) use ($request) {
            return $builder->where('priority', $request->priority);
        })->when(! hasPermission('support_ticket_view_all'), function (Builder $builder) {
            return $builder->where('assigned_id', Auth::id());
        })->when($request->type, function (Builder $builder) use ($request) {
            return $builder->where('type', $request->type);
        })->when($request->search, function (Builder $builder) use ($request) {
            return $builder->where(function ($q) use ($request) {
                $q->where('subject', 'like', '%'.$request->search.'%')
                    ->orWhere('code', 'like', '%'.$request->search.'%');
            });
        });

        return $query->paginate($request->limit ?? 10);
    }

    public function getPaginateData($request, $fields = ['*'])
    {
        $query = $this->model
            ->with(['replies'])
            ->where('user_id', Auth::id())
            ->with('user:id,name,image');

        $query->when($request->date, function (Builder $builder) use ($request) {
            $date = explode(' - ', $request->date);

            return $builder->whereBetween('date', [$date[0], $date[1]]);
        })->when($request->status, function (Builder $builder) use ($request) {
            return $builder->where('status', $request->status);
        })->when($request->priority, function (Builder $builder) use ($request) {
            return $builder->where('priority', $request->priority);
        })->when($request->type, function (Builder $builder) use ($request) {
            return $builder->where('type', $request->type);
        })->when($request->search, function (Builder $builder) use ($request) {
            return $builder->where('subject', 'like', '%'.$request->search.'%')
                ->orWhere('code', 'like', '%'.$request->search.'%');
        });

        return $query->paginate($request->limit ?? 10);
    }

    public function getEmployees()
    {
        return $this->userModel->IsActive()->with('designation:id,title')->companyBranchFilter()->get();
    }

    public function getById($id)
    {
        return $this->model->query()->where('id', $id)->first();
    }

    public function getByCode($ticketId)
    {
        return $this->model->query()
            ->where('code', $ticketId)
            ->with('replies')
            ->first();
    }

    public function show($id)
    {
        return $this->model->where(['id' => $id, 'user_id' => Auth::id()])->firstOrFail();
    }

    public function store($ticket)
    {
        $ticket['code'] = $this->generateCode($this->model, 'TICKET');
        $ticket['user_id'] = Auth::id();
        $ticket['date'] = date('Y-m-d');
        $ticket['status'] = 'open';

        if (isset($ticket['attachment_file']) && $ticket['attachment_file']->isValid()) {
            $file = [
                'disk' => config('filesystems.default'),
                'file' => FileUploadService::file($ticket['attachment_file'], 'supportTicket'),
            ];
            $ticket['attachment_file'] = $file ? json_encode($file) : null;
        }

        $model = $this->model->create($ticket);

        $reply['message'] = $ticket['description'];
        $reply['support_ticket_id'] = $model->id;
        $reply['user_id'] = $model->user_id;

        return $this->ticketReply->create($reply);
    }

    public function generateCode($model, $prefix = 'TICKET')
    {
        do {
            $code = $prefix.rand(10000, 99999);
        } while ($model::where('code', $code)->exists());

        return $code;
    }

    public function update($request, $id)
    {
        $supportTicket = $this->model->findOrFail($id);

        $ticket = [
            'type' => $request->type,
            'priority' => $request->priority,
            'status' => $request->status ?? 'open',
            'assigned_id' => $request->assigned_id,
        ];

        notification()->send([
            'receiver' => $ticket['assigned_id'],
            'title' => 'New Ticket Assigned',
            'message' => "A new {$ticket['type']} ticket with priority {$ticket['priority']} has been created. Current status: {$ticket['status']}.",
            'web_redirect_url' => route('supportTicket.ticketConversation', $supportTicket['code']),
            'mobile_redirect_url' => 'support_ticket',
        ]);

        return $supportTicket->update($ticket);
    }

    public function ticketReply($request, $ticket)
    {
        if ($ticket) {
            $reply = new TicketReply;
            $reply->support_ticket_id = $ticket->id;
            $reply->message = $request->message;
            $reply->user_id = Auth::id();

            if ($request->hasFile('attachment_file')) {
                $file = [
                    'disk' => config('filesystems.default'),
                    'file' => FileUploadService::file($request->attachment_file, 'supportTicket'),
                ];
                $reply->attachment_file = $file ?? null;
            }
            $reply->save();

            $replyMessage = strip_tags($reply->message);
            notification()->send([
                'receiver' => $ticket->assigned_id,
                'title' => 'New Reply on Ticket',
                'message' => "Your ticket #{$ticket->id} has a new reply: \"$replyMessage\"",
                'web_redirect_url' => route('supportTicket.ticketConversation', $ticket->code),
                'mobile_redirect_url' => 'support_ticket',
            ]);

            return successResponse(_trans('common.Support ticket replied successfully'), [], 200);
        } else {
            return errorResponse('Dose not created', [], 400);
        }
    }

    public function destroy($id)
    {
        $ticket = $this->model->findOrFail($id);

        if ($ticket) {
            return $ticket->delete();
        }

        return false;
    }
}
