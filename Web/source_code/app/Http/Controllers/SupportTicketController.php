<?php

namespace App\Http\Controllers;

use App\Repositories\SupportTicketRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportTicketController extends Controller
{
    protected $support;

    public function __construct(SupportTicketRepository $support)
    {
        $this->support = $support;
    }

    public function store(Request $request): JsonResponse
    {
        return $this->support->store($request);
    }

    public function show($id): JsonResponse
    {
        return $this->support->show($id);
    }

    public function listView(Request $request): JsonResponse
    {
        return $this->support->ticketList($request);
    }
}
