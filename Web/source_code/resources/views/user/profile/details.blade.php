@extends('layouts.app')
@section('title', @$title)

@push('css')
    <link rel="stylesheet" href="{{ asset('assets/plugins/fullcalendar/fullcalendar.css') }}" />
@endpush
@section('content')
    <div class="profile-card ot-card mb-16">

        {{-- Profile Card --}}
        <div class="d-flex justify-content-between align-items-center gap-20 flex-wrap mb-20">
            <div class="profile-menu">
                <div class="profile-menu-item d-flex align-items-center gap-10">
                    <div class="user-profile-photo">
                        <img class="img-fluid rounded-circle w-100 h-100 object-fit-cover" src="{{ @$user->avatar }}"
                            width="60" alt="profile image" />
                    </div>
                    <div class="contents">
                        <h2 class="title fw-semibold text-20 pb-6">{{ @$user->name }}</h2>
                        <p class="paragraph m-0">{{ @$user->email }}</p>
                    </div>
                </div>
                <div class="profile-menu-item d-flex align-items-center gap-10">
                    <div class="contents">
                        <p class="paragraph">{{ _trans('common.Employee ID') }}</p>
                        <h6 class="title fw-semibold">{{ @$user->employee_id }}</h6>
                    </div>
                </div>
                <div class="profile-menu-item d-flex align-items-center gap-10 d-none d-lg-flex">
                    <div class="contents">
                        <p class="paragraph">{{ _trans('common.Department') }}</p>
                        <h6 class="title fw-semibold">{{ @$user->role->name }}</h6>
                    </div>
                </div>
                <div class="profile-menu-item d-flex align-items-center gap-10 d-none d-xl-flex">
                    <div class="contents">
                        <p class="paragraph">{{ _trans('common.Phone Number') }}</p>
                        <h6 class="title fw-semibold">{{ @$user->phone }}</h6>
                    </div>
                </div>
            </div>

            <div class="profile-progress-status mb-20">
                <h6 class="text-title text-14 d-flex align-items-center gap-6">
                    {{ _trans('common.Profile Completed') }}
                </h6>
                <div class="progress profile-custom-progress">
                    <div class="progress-bar" role="progressbar"
                        style="width: {{ @$user->personalInfo->profile_percentage }}%;"
                        aria-valuenow="{{ @$user->personalInfo->profile_percentage }}" aria-valuemin="0"
                        aria-valuemax="100">
                        <span class="show-status">{{ @$user->personalInfo->profile_percentage }}% </span>
                    </div>
                </div>
            </div>
            <div class="div">
                @if (request()->has('id') && hasPermission('user_update'))
                    <a href="{{ route('user.form', ['process_id' => encrypt($user->id)]) }}" class="btn-primary-outline">
                        <x-common.icons name="edit" class="" size="20" stroke-width="1.5" />
                        {{ _trans('common.Edit Profile') }}
                    </a>
                @else
                    <a href="javascript:void(0)" class="btn-primary-outline" data-bs-toggle="offcanvas"
                        data-bs-target="#updatePassword" aria-controls="offcanvasRight">
                        <x-common.icons name="card" class="" size="20" stroke-width="1.5" />
                        {{ _trans('common.Change Password') }}
                    </a>
                @endif
            </div>
        </div>

        <div class="user-related-info-wrapper">

            {{-- Profile Tabs --}}
            <ul class="tab-style-2 nav nav-pills mb-3 p-2 rounded-3 mb-30 position-sticky z-3 top-76" id="pills-tab"
                role="tablist">
                @php
                    $currentSlug = request('slug');
                @endphp

                <li class="nav-item">
                    <a href="{{ route('user.profile', ['id' => request('id'), 'slug' => 'overview']) }}"
                        class="nav-link px-3 {{ !request()->has('slug') || $currentSlug === 'overview' ? 'active' : '' }}">
                        <span> {{ _trans('common.Overview') }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('user.profile', ['id' => request('id'), 'slug' => 'time-log']) }}"
                        class="nav-link px-3 {{ $currentSlug === 'time-log' ? 'active' : '' }}">
                        <span>{{ _trans('common.Time Log') }} </span>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('user.profile', ['id' => request('id'), 'slug' => 'monthly-report']) }}"
                        class="nav-link px-3 {{ $currentSlug === 'monthly-report' ? 'active' : '' }}">
                        <span>{{ _trans('common.This Month') }} </span>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('user.profile', ['id' => request('id'), 'slug' => 'employee-lifecycle']) }}"
                        class="nav-link px-3 {{ $currentSlug === 'employee-lifecycle' ? 'active' : '' }}">
                        <span>{{ _trans('common.Employee Lifecycle') }} </span>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('user.profile', ['id' => request('id'), 'slug' => 'duty-calendar']) }}"
                        class="nav-link px-3 {{ $currentSlug === 'duty-calendar' ? 'active' : '' }}">
                        <span>{{ _trans('common.Duty Calender') }} </span>
                    </a>
                </li>
                @if (isModuleActive('Tardy'))
                    <li class="nav-item">
                        <a href="{{ route('user.profile', ['id' => request('id'), 'slug' => 'tardy_rules']) }}"
                            class="nav-link px-3 {{ $currentSlug === 'tardy_rules' ? 'active' : '' }}">
                            <span>{{ _trans('common.Tardy Rules') }} </span>
                        </a>
                    </li>
                @endif
                @if (hasPermission('notice_profile'))
                    <li class="nav-item">
                        <a href="{{ route('user.profile', ['id' => request('id'), 'slug' => 'notice']) }}"
                            class="nav-link px-3 {{ $currentSlug === 'notice' ? 'active' : '' }}">
                            <span>{{ _trans('common.Notice') }} </span>
                        </a>
                    </li>
                @endif

                @if (hasPermission('asset_history_read'))
                    <li class="nav-item">
                        <a href="{{ route('user.profile', ['id' => request('id'), 'slug' => 'asset']) }}"
                            class="nav-link px-3 {{ $currentSlug === 'asset' ? 'active' : '' }}">
                            <span>{{ _trans('common.Assets') }} </span>
                        </a>
                    </li>
                @endif

                @if (isModuleActive('Payroll'))
                    <li class="nav-item">
                        <a href="{{ route('user.profile', ['id' => request('id'), 'slug' => 'payslip']) }}"
                            class="nav-link px-3 {{ $currentSlug === 'payslip' ? 'active' : '' }}">
                            <span>{{ _trans('common.Payslips') }} </span>
                        </a>
                    </li>
                @endif
            </ul>
            {{-- / Profile Tabs --}}

            {{-- Profile Tabs Content --}}
            <div class="tab-content" id="pills-tabContent">
                @if (!request()->has('slug') || request('slug') == 'overview')
                    @include('user.profile.partials.overview')
                @endif

                @if (request()->query('slug') == 'time-log')
                    @include('user.profile.partials.daily_report')
                @endif

                @if (request()->query('slug') == 'monthly-report')
                    @include('user.profile.partials.monthly_report')
                @endif

                @if (request()->query('slug') == 'employee-lifecycle')
                    @include('user.profile.partials.employee_lifecycle')
                @endif

                @if (request()->query('slug') == 'duty-calendar')
                    <div class="ot-card mb-3">
                        <div id='duty_calendar'></div>
                    </div>
                @endif

                @if (request()->query('slug') === 'notice')
                    @include('user.profile.partials.notice')
                @elseif (request()->query('slug') === 'appointment')
                    @include('user.profile.partials.appointment')
                @endif

                @if (request()->query('slug') == 'asset')
                    <div class="ot-card mb-3">
                        @include('user.profile.partials.asset')
                    </div>
                @endif

                @if (request()->query('slug') == 'payslip')
                    <div class="ot-card mb-3">
                        @include('user.profile.partials.payslip')
                    </div>
                @endif
            </div>
            {{-- / Profile Tabs Content --}}
        </div>
    </div>
    {{-- / Profile Card --}}

    {{-- Change Password --}}
    <div class="offcanvas offcanvas-end offcanvas_select2  over-flow-hidden" tabindex="-1" id="updatePassword"
        aria-labelledby="offcanvasRightLabel">
        <div class="offcanvas-header">
            <h5 id="offcanvasRightLabel" class="mb-0">{{ _trans('common.Change Password') }}</h5>
            <button type="button" class="btn-close btn-canvas text-reset" data-bs-dismiss="offcanvas"
                aria-label="Close"></button>
        </div>

        <div class="offcanvas-body">
            <form action="{{ route('user.changePassword') }}" method="post"
                class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-92">
                @csrf
                <div class="row g-y-20">
                    <div class="position-relative">
                        <x-form.input column="col-md-12" name="current_password" label="Current Password"
                            type="password" class="password-field" :required="true" />

                        <span class="password-toggle position-absolute end-0 mt-2 me-3 cursor-pointer" style="top: 32px;">
                            <span class="icon-eye">
                                <x-common.icons name="eye" class="text-subtitle" size="16"
                                    stroke-width="1.5" />
                            </span>
                            <span class="icon-eye-slash d-none">
                                <x-common.icons name="eye-slash" class="text-subtitle" size="16"
                                    stroke-width="1.5" />
                            </span>
                        </span>
                    </div>

                    <div class="position-relative">
                        <x-form.input column="col-md-12" name="password" label="New Password" type="password"
                            :required="true"></x-form.input>

                        <span class="password-toggle position-absolute end-0 mt-2 me-3 cursor-pointer" style="top: 32px;">
                            <span class="icon-eye">
                                <x-common.icons name="eye" class="text-subtitle" size="16"
                                    stroke-width="1.5" />
                            </span>
                            <span class="icon-eye-slash d-none">
                                <x-common.icons name="eye-slash" class="text-subtitle" size="16"
                                    stroke-width="1.5" />
                            </span>
                        </span>
                    </div>

                    <div class="position-relative">
                        <x-form.input column="col-md-12" name="password_confirmation" label="Confirm Password"
                            type="password" :required="true"></x-form.input>

                        <span class="password-toggle position-absolute end-0 mt-2 me-3 cursor-pointer" style="top: 32px;">
                            <span class="icon-eye">
                                <x-common.icons name="eye" class="text-subtitle" size="16"
                                    stroke-width="1.5" />
                            </span>
                            <span class="icon-eye-slash d-none">
                                <x-common.icons name="eye-slash" class="text-subtitle" size="16"
                                    stroke-width="1.5" />
                            </span>
                        </span>
                    </div>

                    {{-- Form Buttons --}}
                    <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
                        <div class="mx-4">
                            <x-form.button></x-form.button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    {{-- / Change Password --}}
@endsection

@push('script')
    <script src="{{ asset('assets/plugins/fullcalendar/fullcalendar.js') }}"></script>

    @if ($errors->has('current_password') || $errors->has('password') || $errors->has('password_confirmation'))
        <script>
            $(document).ready(function() {
                var offcanvasEl = document.getElementById('updatePassword');
                if (offcanvasEl) {
                    var bsOffcanvas = new bootstrap.Offcanvas(offcanvasEl);
                    bsOffcanvas.show();
                }
            });
        </script>
    @endif

    <script>
        $(document).ready(function() {
            let calendarInitialized = false;
            let lastFetchedMonth = '';
            let lastFetchedYear = '';
            let employeeId = `{{ request()->filled('id') ? request('id') : Auth::id() }}`;

            initDutyCalendar();

            function initDutyCalendar() {
                if (calendarInitialized) return;

                $('#duty_calendar').fullCalendar({
                    editable: false,
                    selectable: true,

                    dayClick: function(date, jsEvent, view) {},

                    viewRender: function(view, element) {
                        let monthName = view.intervalStart.format('MMMM');
                        let year = view.intervalStart.format('YYYY');

                        if (monthName !== lastFetchedMonth || year !== lastFetchedYear) {
                            lastFetchedMonth = monthName;
                            lastFetchedYear = year;

                            if (employeeId) fetchDutyCalendar(employeeId, monthName, year);
                        }
                    },

                    eventRender: function(event, element) {
                        const dateStr = moment(event.start).format('YYYY-MM-DD');
                        const $cell = $('.fc-day[data-date="' + dateStr + '"]');

                        if (event.is_weekend) element.addClass('is-weekend');
                        if (event.holiday_id) element.addClass('is-holiday');
                        if (event.duty_schedule_id && !event.leave_id && !event.holiday_id) element
                            .addClass('default-duty');
                        if (event.is_take_meal) element.addClass('is-meal');
                        if (event.is_leave) element.addClass('is-leave');

                        if (event.is_weekend) $cell.addClass('is-weekend');
                        if (event.holiday_id) $cell.addClass('is-holiday');
                        if (event.duty_schedule_id && !event.leave_id && !event.holiday_id) $cell
                            .addClass('default-duty');
                        if (event.is_take_meal) $cell.addClass('is-meal');
                        if (event.is_leave) $cell.addClass('is-leave');
                    },


                });
                calendarInitialized = true;
            }


            function fetchDutyCalendar(employeeId, month, year) {
                let calendar = $('#duty_calendar');

                calendar.fullCalendar('removeEvents');

                $.ajax({
                    url: `{{ route('duty.calendar.event') }}`,
                    type: 'GET',
                    data: {
                        employee_id: employeeId,
                        month: month,
                        year: year
                    },
                    success: function(data) {
                        calendar.fullCalendar('renderEvents', data);
                    },
                    error: function() {
                        console.log("There was an error while fetching events.");
                    }
                });
            }
        })
    </script>

    <script>
        $(document).on('click', '.password-toggle', function() {
            let $wrapper = $(this).closest('.position-relative');
            let $input = $wrapper.find('input');
            let $eye = $(this).find('.icon-eye');
            let $eyeSlash = $(this).find('.icon-eye-slash');

            if ($input.attr('type') === 'password') {
                $input.attr('type', 'text');
                $eye.addClass('d-none');
                $eyeSlash.removeClass('d-none');
            } else {
                $input.attr('type', 'password');
                $eye.removeClass('d-none');
                $eyeSlash.addClass('d-none');
            }
        });
    </script>
@endpush
