@extends('layouts.app')
@section('title', @$title)
@section('content')

    {{-- Card Summary --}}
    <div class="row g-24 mb-3">
        @include('leave.request.leave-count-section')
    </div>

    {{-- Summary --}}
    <div class="row g-y-16 mb-3">
        <div class="col-lg-12">
            <div class="ot-card d-flex gap-24 leave-info-widget">
                <div class="leave_img radius-8 bg-primary ">
                    <img class="radius-8 img-fluid" src="{{ getFilePath($model->applicant->avatar) }}" alt="">
                </div>
                <div class="leave_info_content flex-fill">
                    <h3 class="card-title d-flex align-items-center justify-content-start gap-10 flex-wrap">
                        <span>{{ "{$model->type->name} application for {$model->days}" . Str::plural('Day', $model->duration) }}</span>
                        <x-common.badge :status="$model->status" :data="$status" class="fw-semibold radius-20" />
                    </h3>
                    <div class="leave_info_content_body flex-wrap">
                        {{-- Leave Info --}}
                        <div class="leave_info max-w-350">
                            <div class="total-leave h-calc">
                                <div class="user-related-info d-flex flex-column justify-content-between flex-wrap gap-10">
                                    <div class="user-related-info-item separator-list">
                                        <div class="separator-item d-flex align-items-center gap-10">
                                            <span
                                                class="text-subtitle text-14 title fw-semibold mb-0">{{ _trans('common.Employee Name') }}
                                            </span>
                                            <p
                                                class="paragraph mb-0 fw-semibold text-title text-14 d-flex align-items-center gap-10 text-nowrap">
                                                <span>:</span> {{ $model->applicant->name }}
                                            </p>
                                        </div>
                                        <div class="separator-item d-flex align-items-center gap-10">
                                            <span
                                                class="text-subtitle text-14 title fw-semibold mb-0">{{ _trans('common.Department') }}
                                            </span>
                                            <p
                                                class="paragraph mb-0 fw-semibold text-title text-14 d-flex align-items-center gap-10 text-nowrap">
                                                <span>:</span> {{ @$model->applicant->department->title }}
                                            </p>
                                        </div>
                                        <div class="separator-item d-flex align-items-center gap-10">
                                            <span
                                                class="text-subtitle text-14 title fw-semibold mb-0">{{ _trans('common.Shift') }}
                                            </span>
                                            <p
                                                class="paragraph mb-0 fw-semibold text-title text-14 d-flex align-items-center gap-10 text-nowrap">
                                                <span>:</span> {{ _trans('common.Morning 9am to 5pm') }}
                                            </p>
                                        </div>
                                        <div class="separator-item d-flex align-items-center gap-10">
                                            <span
                                                class="text-subtitle text-14 title fw-semibold mb-0">{{ _trans('common.Manager') }}
                                            </span>
                                            <p
                                                class="paragraph mb-0 fw-semibold text-title text-14 d-flex align-items-center gap-10 text-nowrap">
                                                <span>:</span> {{ @$model->applicant->manager->name }}
                                            </p>
                                        </div>
                                        <div class="separator-item d-flex align-items-center gap-10">
                                            <span
                                                class="text-subtitle text-14 title fw-semibold mb-0">{{ _trans('common.Leave From') }}
                                            </span>
                                            <p
                                                class="paragraph mb-0 fw-semibold text-title text-14 d-flex align-items-center gap-10 text-nowrap">
                                                <span>:</span> {{ formatDate(@$model->leave_from) }}
                                            </p>
                                        </div>
                                        <div class="separator-item d-flex align-items-center gap-10">
                                            <span
                                                class="text-subtitle text-14 title fw-semibold mb-0">{{ _trans('common.Leave To') }}
                                            </span>
                                            <p
                                                class="paragraph mb-0 fw-semibold text-title text-14 d-flex align-items-center gap-10 text-nowrap">
                                                <span>:</span> {{ formatDate(@$model->leave_to) }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="border-right d-none d-xl-block"></div>
                        {{-- Log History --}}
                        <div class="log_history max-w-350">
                            <h6 class="card-title text-16 d-flex align-items-center gap-10 mb-15">
                                <span>{{ _trans('common.Log History') }}</span>
                            </h6>
                            <div class="appointment-schedule">
                                <div class="timeline max-height-300 overflow-y-auto hide-scroll pt-0 pl-0 pb-0">
                                    @forelse ($model->logs() as $log)
                                        <div class="timeline-item">
                                            <div class="time">
                                                {{ formatTime($log->action_time) }}<br><span>{{ formatDate($log->action_date) }}</span>
                                            </div>
                                            <div class="circle"></div>
                                            <div class="content">
                                                <div class="user">
                                                    <div>
                                                        <strong>{{ @$log->action }}</strong><br>
                                                        <span>{!! @$log->message !!}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="paragraph text-subtitle text-14">{{ _trans('common.No log found') }}</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div class="ot-card mb-3">
        {{-- Form --}}
        <div class="row g-y-16">
            <div class="col-md-12">
                <form action="{{ route('leave.request.update', $model->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row g-y-16">
                        <div class="col-md-6  mb-3 border-right">
                            <h3 class="card-title d-flex align-items-center gap-10 mb-3">
                                <span>{{ _trans('common.Reason') }}</span>
                            </h3>
                            <p class="form-control bg-white text-area-view" rows="8" readonly>{!! $model->reason !!}
                            </p>
                        </div>
                        @if ($model->status != 'approved' && $model->manager_id == auth()->user()->id)
                            <div class="col-md-6 mb-3">
                                <h3 class="card-title d-flex align-items-center gap-10 mb-23">
                                    <span>{{ _trans('common.Manager’s Response') }}</span>
                                </h3>
                                <x-form.editor name="response" :value="old('response')" column="col-md-12 col-sm-1" />
                            </div>

                            <x-form.tyne-datepicker type="date" column="col-md-6 col-sm-12 mb-3" id="leave_from"
                                name="leave_from" label="{{ _trans('common.From Date') }}" :value="old('leave_from', $model->leave_from)"
                                :required="true" />

                            <x-form.tyne-datepicker type="date" column="col-md-6 col-sm-12 mb-3" id="leave_to"
                                name="leave_to" label="{{ _trans('common.To Date') }}" :value="old('leave_to', $model->leave_to)"
                                :required="true" />

                            <x-form.select column="col-md-6 col-sm-12" label="{{ _trans('common.Substitute') }}"
                                name="substitute_id" :required="false" id="type_id">
                                <option value="">{{ _trans('common.Select') }}</option>
                                @foreach ($substitute as $user)
                                    <option value="{{ $user->id }}" @selected(old('substitute_id', @$model->substitute_id) == $user->id)>
                                        {{ $user->name }} - {{ $user->designation?->title }}
                                    </option>
                                @endforeach
                            </x-form.select>
                        @else
                            @if ($model->response != null)
                                <div class="col-md-6 col-sm-1 mb-3">
                                    <h3 class="card-title d-flex align-items-center gap-10 mb-14">
                                        <span>{{ _trans('common.Manager’s Response') }}</span>
                                    </h3>
                                    <p class="form-control bg-white text-area-view">{!! $model->response !!}</p>
                                </div>
                            @endif
                        @endif

                        @if ($model->status == 'referred' && $model->referred_to == auth()->user()->id)
                            <div class="col-md-6 mb-3">
                                <h3 class="card-title d-flex align-items-center gap-10 mb-6">
                                    <span>{{ _trans('common.Comment') }}</span>
                                </h3>
                                <x-form.editor name="comment" :value="old('comment')" :required="false"
                                    column="col-md-12 col-sm-1" />
                            </div>
                        @endif

                        <div class="col-md-6 mb-3">
                            <div class="d-flex gap-10 align-items-center flex-wrap">
                                @if ($model->manager_id == auth()->user()->id || $model->referred_to == auth()->user()->id)
                                    <div>
                                        <input type="hidden" id="selected-status" name="status"
                                            value="{{ old('status', $model->status) }}">

                                        <label class="form-label">{{ _trans('common.Action') }}</label>
                                        <div class="buttons-action d-flex gap-10 flex-wrap">
                                            <button type="button" class="btn-cancel-soft min-w-100  selected reject-btn"
                                                data-status="rejected">{{ _trans('common.Reject') }}</button>
                                            <button type="button" class="btn-approve-soft min-w-100 approve-btn "
                                                data-status="approved">{{ _trans('common.Approve') }}</button>
                                            <button type="button" class="btn-regular-soft min-w-100 refer-btn"
                                                data-status="referred">{{ _trans('common.Refer') }}</button>
                                        </div>
                                    </div>
                                @endif

                                <div class="refer-to flex-grow-1 d-none" id="refer-section">
                                    <x-form.select column="col-sm-12 w-100"  label="{{ _trans('common.Referred To') }}"
                                        name="referred_to" :required="true" id="referred_to">
                                        <option value="">{{ _trans('common.Select') }}</option>
                                        @foreach ($referTo as $user)
                                            <option value="{{ $user->id }}" @selected(old('referred_to', @$model->referred_to) == $user->id)>
                                                {{ $user->name }} - {{ $user->designation?->title }}
                                            </option>
                                        @endforeach
                                    </x-form.select>
                                </div>

                            </div>
                        </div>
                    </div>
                    <div class="row">
                        @if (hasPermission('leave_request_update') &&
                                ($model->manager_id == auth()->user()->id || $model->referred_to == auth()->user()->id))
                            <div class="col-lg-12">
                                <div class="d-flex justify-content-end">
                                    <button type="submit"
                                        class="btn-primary-fill text-last">{{ _trans('common.Submit Now') }}</button>
                                </div>
                            </div>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="row g-y-16">
        {{-- Application Show Table --}}
        <div class="col-md-12">
            <div class="ot-card mb-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="card-title d-flex align-items-center gap-10">
                        <span>{{ _trans('common.Previous Applications') }}</span>
                    </h3>
                </div>
                <div class="table-responsive min-height-300">

                    <x-table :searchBox="false" :bulkAction="false" :exportOption="false" :searchButton="false">
                        <table class="table table-bordered" id="table">
                            <thead class="thead">
                                <tr>
                                    <th class="w-90">{{ _trans('common.SL') }}</th>
                                    <th>{{ _trans('common.Leave Type') }}</th>
                                    <th>{{ _trans('common.Leave From') }}</th>
                                    <th>{{ _trans('common.Leave To') }}</th>
                                    <th>{{ _trans('common.Days') }}</th>
                                    <th>{{ _trans('common.Status') }}</th>
                                </tr>
                            </thead>

                            <tbody class="tbody">
                                @forelse ($otherApplications ?? [] as $row)
                                    <tr class="border-0">
                                        <td>{{ @$otherApplications?->firstItem() + $loop->index }}</td>
                                        <td>
                                            <a href="{{ route('leave.request.view', $row->id) }}" target="_blank">
                                                {{ @$row->type->name }}
                                            </a>
                                        </td>
                                        <td>{{ formatDate(@$row->leave_from) }}</td>
                                        <td>{{ formatDate(@$row->leave_to) }}</td>
                                        <td>{{ @$row->days }}</td>
                                        <td>
                                            <x-common.badge :status="$row->status" :data="$status" />
                                        </td>
                                    </tr>
                                @empty
                                    <x-table.empty :colspan="6" />
                                @endforelse
                            </tbody>
                        </table>
                    </x-table>
                </div>
            </div>
            {{-- Pagination --}}
            <x-table.pagination :data="$otherApplications" />
        </div>
    </div>
@endsection

@push('script')
    <script>
        $(document).ready(function() {
            const referSection = $('#refer-section');

            // 1. Sync buttons with current input value
            var currentStatus = $('#selected-status').val();
            $('.buttons-action button').removeClass('selected');
            $('.buttons-action button').each(function() {
                if ($(this).data('status') == currentStatus) {
                    $(this).addClass('selected');
                }
            });

            // 2. Show/hide refer section based on initial value
            toggleReferSection(currentStatus);

            // 3. Handle button clicks
            $('.buttons-action button').on('click', function() {
                $('.buttons-action button').removeClass('selected');
                $(this).addClass('selected');

                var status = $(this).data('status');
                $('#selected-status').val(status);

                toggleReferSection(status);
            });

            // 4. Function to show/hide refer section
            function toggleReferSection(status) {
                if (status === 'referred') {
                    referSection.removeClass('d-none');
                } else {
                    referSection.addClass('d-none');
                }
            }
        });
    </script>
@endpush
