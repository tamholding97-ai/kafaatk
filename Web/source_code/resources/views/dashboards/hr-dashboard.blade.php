@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <div class="row g-y-16 mb-3 d-none d-lg-flex">
        <div class="col-lg-12">
            {{-- HR Summary Card --}}
            @include('dashboards.inc.hr_summary_card')
        </div>
    </div>

    {{-- Today Activity & Pending Request --}}
    <div class="row g-y-16 mb-3 flex-column-reverse flex-xl-row">
        <div class="col-xxl-9 col-xl-7">
            <div class="ot-card h-calc">
                <div class="row g-y-16">
                    <div class="col-xxl-7 col-xl-12 ">
                        <div class="ot-card off-filter-drop-shadow border h-calc">
                            {{-- Today Activity --}}
                            @include('dashboards.inc.today_activity')
                        </div>
                    </div>
                    <div class="col-xxl-5 col-xl-12 ">
                        {{-- Pending Request --}}
                        @include('dashboards.inc.hr_pending_request')
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-3 col-xl-5">
            <div class="attendance-wrapper position-relative off-filter-drop-shadow ot-card h-calc">
                {{-- Start switch button --}}
                <x-radio-switch checkId="checkin_checkout" breakId="break_start_end" leaveId="leave_apply"
                    name="dashboard_place_mode" />
                {{-- End switch button --}}

                {{-- Clock & Date --}}
                @include('attendance.clock')
                {{-- Clock & Date --}}

                {{-- Start Check In/Out --}}
                <div id="checkInOrCheckOutSection" style="display: none;">
                    @include('attendance.check-in-out')
                </div>
                {{-- End Check In/Out --}}

                {{-- Start break start end section --}}
                <div id="breakStarEndSection" style="display: none;">
                    @include('attendance.break-start-end')
                </div>
                {{-- End break start end section --}}

                {{-- Start leave apply section --}}
                <div id="leaveApplySection" style="display: none;">
                    @include('attendance.leave-apply')
                </div>
                {{-- End leave apply section --}}
            </div>
        </div>
    </div>
    {{-- /Today Activity & Pending Request --}}

    {{-- Notice, Not Checked In, Department by Present --}}
    <div class="ot-card mb-3">
        <div class="row g-y-16">
            <div class="col-xxl-4 col-xl-6 col-lg-6">
                {{-- Notice Board --}}
                @include('dashboards.inc.notice_board')
            </div>
            <div class="col-xxl-4 col-xl-6 col-lg-6">
                {{-- Not Checked In --}}
                @include('dashboards.inc.not_check_in')
            </div>
            <div class="col-xxl-4 col-xl-6 col-lg-12">
                {{-- Department by Present --}}
                @include('dashboards.inc.department_by_present')
            </div>
        </div>
    </div>


    {{-- Summary, Leave, Holiday Calendar, Meeting --}}
    <div class="row g-y-16 mb-16">
        <div class="col-lg-12">
            <div class="ot-card">
                <h3 class="card-title d-flex align-items-center justify-content-between gap-10">
                    <span>{{ _trans('common.Summary') }}</span>
                </h3>
                <div class="row g-y-16">
                    <div class="col-xxl-4 col-xl-6 col-lg-12">
                        {{-- Total Leave --}}
                        @include('dashboards.inc.leave_summary')
                    </div>

                    <div class="col-xxl-4 col-xl-6 col-lg-12">
                        {{-- Holiday Calendar --}}
                        @include('dashboards.inc.holiday_calendar')
                    </div>

                    <div class="col-xxl-4 col-xl-6 col-lg-6">
                        {{-- Probation & Salary Review --}}
                        @include('dashboards.inc.probation_salary_review')
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- /Summary, Leave, Appointment, Meeting --}}

    {{-- Selfie Modal --}}
    @if (isEnabledSelfieBaseAttendance())
        @include('attendance.selfie-modal')
    @endif
@endsection

@push('script')
    <script src="{{ asset('assets/js/attendance/attendance.js') }}"></script>
    <script src="{{ asset('assets/js/attendance/break.js') }}"></script>
    <script src="{{ asset('assets/js/attendance/leave.js') }}"></script>

    <script>
        $(document).ready(function() {
            // Attendance functionality
            var isUserBreakRunning = "{{ attendanceStatus('break') }}";
            var checkIn = "{{ attendanceStatus('check_in') }}";
            var checkOut = "{{ attendanceStatus('check_out') }}";

            if (checkIn && checkOut || (!checkIn && !checkOut)) {
                $("#checkin_checkout").prop("disabled", false).prop("checked", true);
                $("#break_start_end").prop("disabled", true);
                $("#leave_apply").prop("disabled", false);
            }

            if (isUserBreakRunning) {
                $("#checkin_checkout").prop("disabled", true);
                $("#break_start_end").prop("disabled", false).prop("checked", true);
                $("#leave_apply").prop("disabled", true);
            }

            function toggleSections() {
                if ($('#checkin_checkout').is(':checked')) {
                    $('#checkInOrCheckOutSection').show();
                    $('#breakStarEndSection').hide();
                    $('#leaveApplySection').hide();
                } else if ($('#break_start_end').is(':checked')) {
                    $('#checkInOrCheckOutSection').hide();
                    $('#breakStarEndSection').show();
                    $('#leaveApplySection').hide();
                } else if ($('#leave_apply').is(':checked')) {
                    $('#checkInOrCheckOutSection').hide();
                    $('#breakStarEndSection').hide();
                    $('#leaveApplySection').show();
                }
            }

            // Run on page load
            toggleSections();

            // Run on radio change
            $('input[name="dashboard_place_mode"]').on('change', toggleSections);
        });
    </script>
@endpush
