@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="chat-container ot-card p-0 mb-24">
        <!-- Chat Main Area -->
        <div class="chat-main">
            <div class="chat-main-header">
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('supportTicket.index') }}" class="line-height-1">
                        <span class="action-icon rounded-circle" variant="primary" size="icon">
                            <x-common.icons name="arrow-left" class="text-white" size="18" stroke-width="1.5" />
                        </span>
                    </a>
                    <h5 class="mb-0">{{ $title }} | <span class="text-primary">#{{ $model->code }}</span></h5>
                </div>
            </div>
            {{-- main chat --}}
            <div class="chat-messages" id="chatMessages">
                <div class="d-flex flex-column gap-24">
                    @foreach ($model->replies as $reply)
                        <div class="ot-card border p-12">
                            <div class="ticket-header">
                                <div class="ticket-user">
                                    <img src="{{ $reply->user->avatar }}" alt="Staff Member"
                                        class="ticket-user-avatar mt-4">
                                    <div class="d-flex flex-column">
                                        <span
                                            class="ticket-user-name text-title text-14 fw-semibold">{{ $reply->user->name }}</span>
                                        {{-- `?->`, because designation is nullable and the
                                             workspace ADMINISTRATOR never has one: provisioning
                                             creates that user before any designation exists.
                                             So this 500'd for a real customer the moment the
                                             admin replied to a ticket, in every workspace. --}}
                                        <span class="mt-4 text-subtitle text-12">{{ $reply->user?->designation?->title ?? '—' }} |
                                            {{ $reply->user->email }} </span>
                                    </div>
                                </div>
                                <div class="ticket-datetime">
                                    <div class="text-subtitle text-12">
                                        {{ formatDate($reply->created_at) . ' | ' . formatTime($reply->created_at) }}</div>
                                </div>
                            </div>
                            <div class="ticket-content mt-12">
                                <p class="ticket-description text-subtitle mb-0 mt-6 mb-0">{!! $reply->message !!}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

            </div>
            {{-- text submit --}}
            <div class="chat-input-container">
                <form action="{{ route('supportTicket.reply', $model->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <x-form.editor name="message" label="Reply" :value="old('reply')" :required="true" height="100px" />
                    <button class="sent-btn btn-primary-fill float-end w-auto radius-4 pl-16 pr-16 mt-10" id="sendBtn">
                        Reply now
                    </button>
                </form>
            </div>
            <input type="file" id="imageInput" accept="image/*" style="display: none;">
            <input type="file" id="fileInput" accept="*/*" style="display: none;">
            {{-- new --}}
        </div>
        <!-- Chat Sidebar -->
        <div class="chat-sidebar p-4">
            <div class="pt-16 pb-16">
                <div class="d-flex flex-column justify-content-between align-items-center">
                    <div class="d-flex flex-column justify-content-start align-items-center gap-30">
                        <a href="" class="d-flex flex-column align-items-center">
                            <div class="profile-img position-relative">
                                <div class="border rounded-circle wh-90 mb-6 overflow-hidden bg-primary">
                                    <img class="w-100 h-auto object-fit-cover" src="{{ $model->user->avatar }}"
                                        alt="Avatar">
                                </div>
                            </div>
                            <p class="text-14 fw-semibold text-title mb-0">{{ $model->user->name }}</p>
                            <span class="text-14 fw-semibold text-primary">#{{ $model->code }}</span>
                        </a>
                        <div class="d-flex flex-column justify-content-center align-items-center gap-1">
                            <div class="d-flex align-items-center gap-10 mb-8">
                                <x-common.badge :data="[
                                    'open' => 'primary',
                                    'in_progress' => 'warning',
                                    'resolved' => 'info',
                                    'closed' => 'success',
                                ]" :status="$model->status"
                                    class="radius-20 support-ticket-badge" />
                                <x-common.badge :data="['issue' => 'destructive', 'request' => 'info', 'query', 'primary']" :status="$model->type"
                                    class="radius-20 support-ticket-badge" />
                                <x-common.badge :data="['high' => 'destructive', 'medium' => 'warning', 'low' => 'success']" :status="$model->priority"
                                    class="radius-20 support-ticket-badge" />
                            </div>
                            <a href="" class="text-14 fw-semibold text-title mb-0">{{ _trans('common.Subject') }}:
                                {{ $model->subject }}</a>
                            <span class="text-12 text-subtitle">{{ _trans('common.Created') }}: <span
                                    title="{{ $model->created_at->diffForHumans() }}">{{ formatDate($model->created_at) }}</span>
                                | {{ _trans('common.Last update') }}: {{ formatDate($model->last_update) }}</span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-16 mt-30">
                        <p class="mb-0 d-flex align-items-end gap-6">
                            @if ($model->replies->count() > 1)
                                <x-common.icons name="message" class="text-subtitle" size="18" stroke-width="1.5" />
                                <span class="text-14">{{ sprintf('%02d', $model->replies->count()) }}
                                    {{ _trans('common.Responses') }}</span>
                            @else
                                <x-common.icons name="help" class="text-subtitle" size="18" stroke-width="1.5" />
                                <span class="text-14">{{ _trans('common.New') }}</span>
                            @endif
                        </p>
                        @if (@$model->assigned)
                            <div class="mb-0 d-flex align-items-center gap-6" title="Assigned">
                                <img src="{{ $model->assigned?->avatar }}" alt="User 1" class="avatar">
                                <a href="{{ route('user.profile', ['id' => $model->assigned?->id]) }}"
                                    class="text-14 text-primary">{{ $model->assigned?->name }}</a>
                            </div>
                        @else
                            <p class="mb-0 d-flex align-items-end gap-6" title="Assigned">
                                <x-common.icons name="user-profile" class="text-subtitle" size="18"
                                    stroke-width="1.5" />
                                <a href="{{ route('supportTicket.ticketConversation', $model->code) }}"
                                    class="text-14">{{ _trans('common.Unassigned') }}</a>
                            </p>
                        @endif
                    </div>

                    @if (hasPermission('support_ticket_manage'))
                        <form action="{{ route('supportTicket.update', $model->id) }}" method="POST">
                            @csrf
                            <div class="row mt-5 gap-3">
                                {{-- type --}}
                                <x-form.select id="type" name="type" label="Type" :value="@$model->type"
                                    :required="true" column="col-sm-12" class="ticket-field-change" data-type="type">
                                    <option value="" disabled selected>{{ _trans('common.Choose One') }}
                                    </option>
                                    @foreach ($ticketType as $type)
                                        <option @selected(@$model->type == $type) value="{{ $type }}">
                                            {{ _trans('common.' . formatTitleCase($type)) }}</option>
                                    @endforeach
                                </x-form.select>

                                {{-- priority --}}
                                <x-form.select id="priority" name="priority" label="Priority" :value="@$model->priority"
                                    :required="true" column="col-sm-12" class="ticket-field-change"
                                    data-type="priority">
                                    <option value="" disabled selected>{{ _trans('common.Choose One') }}
                                    </option>
                                    @foreach ($ticketPriority as $priority)
                                        <option @selected(@$model->priority == $priority) value="{{ $priority }}">
                                            {{ _trans('common.' . formatTitleCase($priority)) }}</option>
                                    @endforeach
                                </x-form.select>

                                @if ($model->assigned_id == auth()->id())
                                    {{-- status --}}
                                    <x-form.select id="status" name="status" label="Status" :value="@$model->status"
                                        :required="true" column="col-sm-12" class="ticket-field-change"
                                        data-type="status">
                                        <option value="" disabled selected>{{ _trans('common.Choose One') }}
                                        </option>
                                        @foreach ($ticketStatus as $status)
                                            <option @selected(@$model->status == $status) value="{{ $status }}">
                                                {{ _trans('common.' . formatTitleCase($status)) }}</option>
                                        @endforeach
                                    </x-form.select>
                                @endif

                                {{-- Assigned To --}}
                                <x-form.select id="assigned_id" name="assigned_id" label="Assign" :value="@$model->assigned_id"
                                    :required="true" column="col-sm-12" class="ticket-field-change" data-type="status">
                                    <option value="" disabled selected>{{ _trans('common.Choose One') }}
                                    </option>
                                    @foreach ($employees as $employee)
                                        <option @selected(@$model->assigned_id == $employee->id) value="{{ $employee->id }}">
                                            {{ @$employee->name }} ({{ @$employee->designation->title }})
                                        </option>
                                    @endforeach
                                </x-form.select>

                                <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
                                    <div class="mx-4">
                                        <x-form.button title="{{ _trans('common.Save Actions') }}"></x-form.button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    @endif
                </div>

                @if (hasPermission('support_ticket_update'))
                    <form action="{{ route('supportTicket.update', $model->id) }}" method="POST">
                        @csrf
                        <div class="row mt-5 gap-3">
                            {{-- type --}}
                            <x-form.select id="type" name="type" label="Type" :value="@$model->type"
                                :required="true" column="col-sm-12" class="ticket-field-change" data-type="type">
                                <option value="" disabled selected>{{ _trans('common.Choose One') }}
                                </option>
                                @foreach ($ticketType as $type)
                                    <option @selected(@$model->type == $type) value="{{ $type }}">
                                        {{ _trans('common.' . formatTitleCase($type)) }}</option>
                                @endforeach
                            </x-form.select>

                            {{-- priority --}}
                            <x-form.select id="priority" name="priority" label="Priority" :value="@$model->priority"
                                :required="true" column="col-sm-12" class="ticket-field-change" data-type="priority">
                                <option value="" disabled selected>{{ _trans('common.Choose One') }}
                                </option>
                                @foreach ($ticketPriority as $priority)
                                    <option @selected(@$model->priority == $priority) value="{{ $priority }}">
                                        {{ _trans('common.' . formatTitleCase($priority)) }}</option>
                                @endforeach
                            </x-form.select>

                            {{-- status --}}
                            <x-form.select id="status" name="status" label="Status" :value="@$model->status"
                                :required="true" column="col-sm-12" class="ticket-field-change" data-type="status">
                                <option value="" disabled selected>{{ _trans('common.Choose One') }}
                                </option>
                                @foreach ($ticketStatus as $status)
                                    <option @selected(@$model->status == $status) value="{{ $status }}">
                                        {{ _trans('common.' . formatTitleCase($status)) }}</option>
                                @endforeach
                            </x-form.select>

                            {{-- Assigned To --}}
                            <x-form.select id="assigned_id" name="assigned_id" label="Assign" :value="@$model->assigned_id"
                                :required="true" column="col-sm-12" class="ticket-field-change" data-type="status">
                                <option value="" disabled selected>{{ _trans('common.Choose One') }}
                                </option>
                                @foreach ($employees as $employee)
                                    <option @selected(@$model->assigned_id == $employee->id) value="{{ $employee->id }}">
                                        {{ @$employee->name }} ({{ @$employee->designation }})
                                    </option>
                                @endforeach
                            </x-form.select>

                            <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
                                <div class="mx-4">
                                    <x-form.button title="Save Actions"></x-form.button>
                                </div>
                            </div>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
@push('script')
    <script>
        window.addEventListener('load', function() {
            const container = document.getElementById('chatMessages');
            if (container) {
                container.scrollTop = container.scrollHeight;
            }
        });
    </script>
@endpush
