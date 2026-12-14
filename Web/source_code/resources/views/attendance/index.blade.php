@extends('layouts.app')
@section('title', @$data['title'])

@section('content')

    <x-container :title="@$data['title']">
        <x-table :tableResponsive="true" :bulkAction="false" :exportOption="request()->view != 'block'" :searchBox="hasPermission('see_others_attendance')">
            <x-slot name="filters">
                @if (hasPermission('see_others_attendance'))
                    <div class="form-group w-lg-100">
                        <select name="department_id" class="form-select select2-input ot-input mb-3 modal_select2">
                            <option value=""> {{ _trans('common.Select Department') }}</option>
                            @foreach ($data['departments'] ?? [] as $department)
                                <option {{ request('department_id') == $department->id ? 'selected' : '' }}
                                    value="{{ $department->id }}">{{ $department->title }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="form-group w-lg-100">
                     <x-form.tyne-datepicker type="date" column="col-lg-12" name="start_date" :value="request('start_date')"/>
                </div>

                <div class="form-group w-lg-100">
                    <x-form.tyne-datepicker type="date" column="col-lg-12" name="end_date" :value="request('end_date')"/>
                </div>
            </x-slot>

            {{-- View Mode --}}
            <x-slot name="rightButtons">
                <div class="btn-primary-outline mode-view-btn d-flex align-items-center gap-10 flex-wrap">
                    <a href="{{ route('attendance.index', ['view' => 'block']) }}"
                        class="{{ request()->view == 'block' ? 'active' : '' }}">
                        <x-common.icons name="grid" class="text-subtitle" size="20" stroke-width="1.5" />
                    </a>
                    <span class="divider"></span>
                    <a href="{{ route('attendance.index', ['view' => 'list']) }}"
                        class="{{ request()->view == 'list' ? 'active' : '' }}">
                        <x-common.icons name="list_layout" class="text-subtitle" size="21" stroke-width="1.5" />
                    </a>
                </div>
            </x-slot>
            {{-- /View Mode --}}

            @if (request()->view == 'block')
                @forelse ($data['collections'] ?? [] as $row)
                    <div class="mb-3">
                        <x-attendance-timeline-component :row="$row->all" :details="true" />
                    </div>
                    <hr>
                @empty
                    <x-table.empty :colspan="12" />
                @endforelse
            @else
                <table class="table table-bordered  " id="table">
                    <thead class="thead">
                        <tr>
                            <th class="w-40">#</th>
                            <th class="sticky-column">{{ _trans('common.Employee') }}</th>
                            <th>{{ _trans('common.Date') }}</th>
                            <th>{{ _trans('common.Duty Time') }}</th>
                            <th>{{ _trans('common.Check In') }}</th>
                            <th>{{ _trans('common.Check Out') }}</th>
                            <th>{{ _trans('common.Stay Time') }}</th>
                            <th>{{ _trans('common.Break') }}</th>
                            <th>{{ _trans('common.Worked Time') }}</th>
                            <th>{{ _trans('common.Location') }}</th>
                            {{-- Module-active, NOT isEnabledSelfieBaseAttendance(): that helper asks whether
                                 the *logged-in viewer* takes selfies, which is the right question when
                                 capturing your own attendance but the wrong one here. An admin on
                                 normal_attendance would otherwise never see the selfies their staff took. --}}
                            @if (isModuleActive('SelfieBasedAttendance'))
                                <th>{{ _trans('common.Checkin Image') }}</th>
                                <th>{{ _trans('common.Checkout Image') }}</th>
                            @endif
                        </tr>

                    </thead>
                    <tbody class="tbody">
                        @forelse ($data['collections'] ?? [] as $row)
                            <tr>
                                <td>{{ @$data['collections']->firstItem() + $loop->index }}</td>
                                <td class="sticky-column">
                                    <x-form.user-info :id="$row->user_id" :image="@$row->avatar" :name="@$row->name" :employeeId="$row->employee_id"
                                        :designation="$row->designation" />
                                </td>
                                <td>
                                    <div class="d-flex flex-column align-items-start gap-1">
                                        <span class="line-height-1h">{{ @$row->date }} </span>
                                        <span class="info-status ">{{ $row->duty_schedule }}</span>
                                    </div>
                                </td>
                                <td>
                                    {{ formatTime(@$row->duty_schedule_start) }} - {{ formatTime(@$row->duty_schedule_end) }}
                                </td>
                                <td>
                                    <div class="d-flex flex-column align-items-start gap-8">
                                        @if (@$row->checkin_status == 'late')
                                            {{-- Late Check-in --}}
                                            <span class="de-active-status d-inline-block">{{ @$row->checkin }}</span>
                                        @else
                                            {{-- Actual Time --}}
                                            <span class="active-status d-inline-block"> {{ @$row->checkin }}</span>
                                        @endif

                                        {{-- Late Check-in Reason --}}
                                        @if (@$row->checkin_info['reason'])
                                            <p class="warning-active-status d-inline-block min-w-100 max-w-200 text-wrap pt-1 pb-1 radius-4 h-auto">
                                                <span class="text-title fw-semibold">{{ _trans('common.Reason') }}</span>
                                                <span class="text-subtitle">{{ @@$row->checkin_info['reason'] }}</span>
                                            </p>
                                        @endif

                                        {{-- Manual Check-in --}}
                                        @if (@$row->checkin_info['is_manual'])
                                            <span class="info-status d-inline-block">
                                                {{ _trans('common.Manual Check-in') }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column align-items-start gap-8">
                                        @if (!$row->checkout_status)
                                            {{-- Not Checkout --}}
                                            <span class="warning-active-status d-inline-block">
                                                {{ _trans('common.N/A') }}
                                            </span>
                                        @elseif($row->checkout_status == 'left_early')
                                            {{-- Early Exit --}}
                                            <span class="de-active-status d-inline-block">{{ @$row->checkout }}</span>
                                        @else
                                            {{-- Actual Time --}}
                                            <span class="active-status d-inline-block"> {{ @$row->checkout }}</span>
                                        @endif

                                        {{-- Auto Checkout --}}
                                        @if (@$row->checkout_info['is_auto_checkout'])
                                            <p class="de-active-status d-inline-flex align-items-center gap-6">
                                                <x-common.icons name="warning" class="" size="14"
                                                    stroke-width="1.5" />
                                                <span>{{ _trans('common.Auto Checkout') }}</span>
                                            </p>
                                        @endif

                                        {{-- Early Exit Reason --}}
                                        @if (@$row->checkout_info['reason'])
                                            <p class="warning-active-status d-inline-block min-w-100max-w-200 text-wrap pt-1 pb-1 radius-4 h-auto">
                                                <span class="text-title fw-semibold">{{ _trans('common.Reason') }} </span>
                                                <span class="text-subtitle">
                                                    {{ @@$row->checkout_info['reason'] }}
                                                </span>
                                            </p>
                                        @endif

                                        {{-- Manual Check-out --}}
                                        @if (@$row->checkout_info['is_manual'])
                                            <span class="info-status d-inline-block">
                                                {{ _trans('common.Manual Check-out') }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-12 fw-semibold text-title flex-fill">{{ @$row->stay_time }}</td>
                                <td>
                                    <div class="d-flex flex-column align-items-start gap-8">
                                        <span>{{ @$row->break_time }}</span>
                                    </div>
                                </td>
                                <td class="text-12 fw-semibold text-title flex-fill">{{ @$row->worked_time }}</td>
                                <td>
                                    {{-- Checkin Location --}}
                                    <div class="location-info">
                                        <span class="text-title fw-semibold">{{ _trans('common.Checkin : ') }}</span>
                                        @if (@$row->checkin_info['latitude'] && @$row->checkin_info['longitude'])
                                            <a href="https://www.google.com/maps?q={{ @$row->checkin_info['latitude'] }},{{ @$row->checkin_info['longitude'] }}"
                                                target="_blank">
                                                {{ @$row->checkin_info['location'] }}
                                            </a>
                                        @else
                                            {{ @$row->checkin_info['location'] }}
                                        @endif
                                    </div>

                                    {{-- Checkout Location --}}
                                    <div class="location-info">
                                        <span class="text-title fw-semibold">{{ _trans('common.Checkout :') }}</span>
                                        @if (@$row->checkout_info['latitude'] && @$row->checkout_info['longitude'])
                                            <a href="https://www.google.com/maps?q={{ @$row->checkout_info['latitude'] }},{{ @$row->checkout_info['longitude'] }}"
                                                target="_blank">
                                                {{ @$row->checkout_info['location'] ?? 'N?A' }}
                                            </a>
                                        @else
                                            {{ @$row->checkout_info['location'] ?? 'N/A' }}
                                        @endif
                                    </div>
                                </td>

                                @if (isModuleActive('SelfieBasedAttendance'))
                                    {{-- getFilePath() always returns a URL (a fallback avatar when the column
                                         is null), so test the raw model column to tell "no selfie taken"
                                         apart from a real one — only real selfies open the zoom viewer. --}}
                                    @php
                                        $checkinSelfie = @$row->all->check_in_image;
                                        $checkoutSelfie = @$row->all->check_out_image;
                                    @endphp
                                    <td>
                                        <div class="profile-image rounded-circle">
                                            <img src="{{ $row->checkin_image }}" alt="checkin_image"
                                                class="w-50 height-50 overflow-hidden rounded-circle @if ($checkinSelfie) js-selfie @endif"
                                                @if ($checkinSelfie) role="button" tabindex="0" title="{{ _trans('common.Check In') }} — {{ @$row->name }}"
                                                    data-full="{{ $row->checkin_image }}"
                                                    data-label="{{ @$row->name }} · {{ _trans('common.Check In') }} · {{ @$row->checkin }}" @endif>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="profile-image rounded-circle">
                                            <img src="{{ $row->checkout_image }}" alt="checkout_image"
                                                class="w-50 height-50 overflow-hidden rounded-circle @if ($checkoutSelfie) js-selfie @endif"
                                                @if ($checkoutSelfie) role="button" tabindex="0" title="{{ _trans('common.Check Out') }} — {{ @$row->name }}"
                                                    data-full="{{ $row->checkout_image }}"
                                                    data-label="{{ @$row->name }} · {{ _trans('common.Check Out') }} · {{ @$row->checkout }}" @endif>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <x-table.empty :colspan="12" />
                        @endforelse
                    </tbody>
                </table>
            @endif
        </x-table>
        <x-table.pagination :data="$data['collections']"></x-table.pagination>
    </x-container>
@endsection

@if (isModuleActive('SelfieBasedAttendance'))
    {{-- Attendance selfie viewer. Built on the Bootstrap 5 modal already loaded by
         layouts.inc.scripts — the project ships no lightbox plugin, and adding one to a
         licensed vendor tree for a single screen isn't worth it. --}}
    <div class="modal fade" id="selfieZoomModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header align-items-center">
                    <h6 class="modal-title text-14 fw-semibold mb-0" id="selfieZoomLabel"></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                        aria-label="{{ _trans('common.Close') }}"></button>
                </div>

                <div class="modal-body p-0">
                    <div id="selfieZoomStage"
                        style="overflow:hidden;background:#1b1b1b;height:70vh;display:flex;align-items:center;justify-content:center;cursor:grab;">
                        <img id="selfieZoomImg" src="" alt="attendance selfie" draggable="false"
                            style="max-width:100%;max-height:70vh;transform-origin:center center;transition:transform .12s ease-out;user-select:none;">
                    </div>
                </div>

                <div class="modal-footer justify-content-center gap-2 py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-zoom="out">&minus;</button>
                    <span id="selfieZoomLevel" class="text-12 fw-semibold" style="min-width:56px;text-align:center;">100%</span>
                    <button type="button" class="btn btn-sm btn-secondary" data-zoom="in">+</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-zoom="reset">
                        {{ _trans('common.Reset') }}
                    </button>
                    {{-- deliberately NOT common.Open: that key already exists as the ticket *status*
                         ("مفتوح" / "Abierto" / "打开"), which reads wrong on an action button. --}}
                    <a id="selfieZoomOpen" href="#" target="_blank" rel="noopener"
                        class="btn btn-sm btn-outline-primary">{{ _trans('common.Open full size') }}</a>
                </div>
            </div>
        </div>
    </div>

    @push('script')
        <script>
            $(function() {
                var MIN = 1,
                    MAX = 6,
                    STEP = 0.35;
                var scale = 1,
                    tx = 0,
                    ty = 0,
                    dragging = false,
                    sx = 0,
                    sy = 0;

                var $modal = $('#selfieZoomModal'),
                    $img = $('#selfieZoomImg'),
                    $stage = $('#selfieZoomStage'),
                    $level = $('#selfieZoomLevel');

                function apply() {
                    $img.css('transform', 'translate(' + tx + 'px,' + ty + 'px) scale(' + scale + ')');
                    $level.text(Math.round(scale * 100) + '%');
                    $stage.css('cursor', scale > 1 ? 'grab' : 'default');
                }

                function zoom(delta) {
                    var next = Math.min(MAX, Math.max(MIN, scale + delta));
                    if (next === scale) return;
                    scale = next;
                    if (scale === 1) {
                        tx = ty = 0;
                    } // recentre when fully zoomed out
                    apply();
                }

                function reset() {
                    scale = 1;
                    tx = ty = 0;
                    apply();
                }

                $(document).on('click keydown', 'img.js-selfie', function(e) {
                    if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
                    e.preventDefault();
                    var $t = $(this);
                    $img.attr('src', $t.data('full'));
                    $('#selfieZoomLabel').text($t.data('label') || '');
                    $('#selfieZoomOpen').attr('href', $t.data('full'));
                    reset();
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('selfieZoomModal')).show();
                });

                $modal.on('click', '[data-zoom]', function() {
                    var a = $(this).data('zoom');
                    a === 'in' ? zoom(STEP) : a === 'out' ? zoom(-STEP) : reset();
                });

                // wheel zoom
                $stage.on('wheel', function(e) {
                    e.preventDefault();
                    zoom(e.originalEvent.deltaY < 0 ? STEP : -STEP);
                });

                // drag to pan once zoomed in
                $stage.on('mousedown', function(e) {
                    if (scale <= 1) return;
                    dragging = true;
                    sx = e.clientX - tx;
                    sy = e.clientY - ty;
                    $stage.css('cursor', 'grabbing');
                    e.preventDefault();
                });
                $(document).on('mousemove', function(e) {
                    if (!dragging) return;
                    tx = e.clientX - sx;
                    ty = e.clientY - sy;
                    apply();
                });
                $(document).on('mouseup', function() {
                    if (!dragging) return;
                    dragging = false;
                    $stage.css('cursor', 'grab');
                });

                // keyboard: +/- to zoom, 0 to reset (modal is focused when open)
                $modal.on('keydown', function(e) {
                    if (e.key === '+' || e.key === '=') zoom(STEP);
                    else if (e.key === '-') zoom(-STEP);
                    else if (e.key === '0') reset();
                });

                $modal.on('hidden.bs.modal', reset);
            });
        </script>
    @endpush
@endif
