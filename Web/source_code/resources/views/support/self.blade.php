@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="row g-y-20 mb-3">
        <div class="{{ hasPermission('support_ticket_create') ? 'col-xxl-9 col-xl-8 col-lg-12' : 'col-xxl-12' }}">
            <x-container title="{{ @$title }}">
                <x-table :exportOption="false" permission="support_ticket_create" :bulkAction="false">
                    <x-slot name="filters">
                        <x-form.select name="status" :plain="true">
                            <option value="">{{ _trans('common.Select Status') }}</option>
                            <option value="open" @selected(request('status') == 'open')>{{ _trans('common.Open') }}</option>
                            <option value="in_progress" @selected(request('status') == 'in_progress')>{{ _trans('common.In Progress') }}
                            </option>
                            <option value="resolved" @selected(request('status') == 'resolved')>{{ _trans('common.Resolved') }}</option>
                            <option value="closed" @selected(request('status') == 'closed')>{{ _trans('common.Closed') }}</option>
                        </x-form.select>

                        <x-form.select name="priority" :plain="true">
                            <option value="">{{ _trans('common.Select Priority') }}</option>
                            <option value="high" @selected(request('priority') == 'high')>{{ _trans('common.High') }}</option>
                            <option value="medium" @selected(request('priority') == 'medium')>{{ _trans('common.Medium') }}</option>
                            <option value="low" @selected(request('priority') == 'low')>{{ _trans('common.Low') }}</option>
                        </x-form.select>

                        <x-form.select name="type" :plain="true">
                            <option value="">{{ _trans('common.Select Type') }}</option>
                            <option value="issue" @selected(request('type') == 'issue')>{{ _trans('common.Issue') }}</option>
                            <option value="request" @selected(request('type') == 'request')>{{ _trans('common.Request') }}</option>
                            <option value="query" @selected(request('type') == 'query')>{{ _trans('common.Query') }}</option>
                            <option value="other" @selected(request('type') == 'other')>{{ _trans('common.Other') }}</option>
                        </x-form.select>

                    </x-slot>
                    <div class="">
                        @forelse ($collection ?? [] as $row)
                            <div class="border-top pt-16 pb-16">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex justify-content-start align-items-center gap-30">
                                        <a href="{{ route('user.profile', ['id' => $row->user_id]) }}"
                                            class="d-flex flex-column align-items-center">
                                            <div class="profile-img position-relative">
                                                <div class="border rounded-circle wh-40 mb-6 overflow-hidden bg-primary">
                                                    <img class="img-fluid" src="{{ @$row->user->avatar }}"
                                                        alt="{{ @$row->user->name }}">
                                                </div>
                                            </div>
                                            <p class="text-12 fw-semibold text-title mb-0">{{ $row->user->name }}</p>
                                            <span class="text-12 fw-semibold">{{ $row->user->employee_id }}</span>
                                        </a>
                                        <div class="d-flex flex-column justify-content-center align-items-start gap-1">
                                            <div class="d-flex align-items-center gap-10 mb-8">
                                                <x-common.badge :data="[
                                                    'open' => 'primary',
                                                    'in_progress' => 'warning',
                                                    'resolved' => 'info',
                                                    'closed' => 'success',
                                                ]" :status="$row->status"
                                                    class="radius-20 support-ticket-badge" />
                                                <x-common.badge :data="[
                                                    'issue' => 'destructive',
                                                    'request' => 'info',
                                                    'query',
                                                    'primary',
                                                ]" :status="$row->type"
                                                    class="radius-20 support-ticket-badge" />
                                                <x-common.badge :data="[
                                                    'high' => 'destructive',
                                                    'medium' => 'warning',
                                                    'low' => 'success',
                                                ]" :status="$row->priority"
                                                    class="radius-20 support-ticket-badge" />
                                            </div>
                                            <a href="{{ route('supportTicket.ticketConversation', $row->code) }}"
                                                class="text-14 fw-semibold text-title mb-0">{{ $row->subject }}
                                            </a>

                                            <div class="d-flex gap-2 align-items-center">
                                                <span class="text-12 fw-semibold text-primary">#{{ $row->code }}</span>
                                                <span class="text-12 text-subtitle">{{ _trans('common.Created') }}: <span
                                                        title="{{ $row->created_at->diffForHumans() }}">{{ formatDate($row->created_at) }}</span>
                                                    | {{ _trans('common.Last update') }}:
                                                    {{ formatDate($row->last_update) }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-column gap-6">
                                        @if (@$row->assigned)
                                            <div class="mb-0 d-flex align-items-center gap-6" title="Assigned">
                                                <img src="{{ $row->assigned?->avatar }}" alt="User 1" class="avatar">
                                                <a href="{{ route('user.profile', ['id' => $row->assigned?->id]) }}"
                                                    class="text-14 text-primary">{{ $row->assigned?->name }}</a>
                                            </div>
                                        @else
                                            <p class="mb-0 d-flex align-items-center gap-6" title="Assigned">
                                                <x-common.icons name="user-profile" class="text-subtitle" size="18"
                                                    stroke-width="1.5" />
                                                <a href="{{ route('supportTicket.ticketConversation', $row->code) }}"
                                                    class="text-14">{{ _trans('common.Unassigned') }}</a>
                                            </p>
                                        @endif
                                        <div class="mb-0 d-flex align-items-center gap-6">
                                            @if ($row->replies->count() > 1)
                                                <x-common.icons name="message" class="text-subtitle" size="18"
                                                    stroke-width="1.5" />
                                                <span class="text-14">{{ sprintf('%02d', $row->replies->count()) }}
                                                    {{ _trans('common.Responses') }}</span>
                                            @else
                                                <x-common.icons name="help" class="text-subtitle" size="18"
                                                    stroke-width="1.5" />
                                                <span class="text-14">{{ _trans('common.New') }}</span>
                                            @endif
                                        </div>
                                        <p class="mb-0">
                                            <a href="{{ route('supportTicket.ticketConversation', $row->code) }}"
                                                class="d-flex align-items-end gap-6">
                                                <x-common.icons name="arrow_loop" class="text-subtitle" size="18"
                                                    stroke-width="1.5" />
                                                <span class="text-14 ">{{ _trans('common.Reply Message') }}</span>
                                            </a>
                                        </p>
                                        @if (count($row->replies) == 1 && hasPermission('support_ticket_delete'))
                                            <p class="mb-0 text-danger">
                                                <x-table.action.delete url="{{ route('supportTicket.delete', $row->id) }}"
                                                    permission="" class="text-danger" btnIconClass="text-danger" />
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <x-table.empty :colspan="10" />
                        @endforelse
                    </div>
                </x-table>
                {{-- Pagination --}}
                <x-table.pagination :data="@$collection" />
            </x-container>
        </div>
        <div class="col-lg-3">
            <div class="ot-card h-88vh over-flow-hidden position-relative" permission="support_ticket_create">
                <h5 class="card-title">{{ $formTitle }}</h5>
                @include('support.form', [
                    'route' => @$supportTicket
                        ? route('supportTicket.update', @$supportTicket->id)
                        : route('supportTicket.store'),
                    'type' => @$supportTicket ? 'PUT' : 'POST',
                    'data' => @$supportTicket,
                ])
            </div>
        </div>
    </div>

@endsection
