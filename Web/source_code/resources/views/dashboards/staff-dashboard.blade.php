@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')

    {{-- Today Time Log & This Month , Attendance --}}
    <div class="row g-y-20 flex-column-reverse flex-xl-row mb-3 ">
        <div class="col-xxl-9 col-xl-7">
            <div class="ot-card h-calc">

                {{-- Today Time Log --}}
                @include('dashboards.inc.today_time_log')
                {{-- / Today Time Log --}}

                {{-- Current month attendance report --}}
                @include('dashboards.inc.current_month_attendance_report')
                {{-- / Current month attendance report --}}

            </div>
        </div>

        <div class="col-xxl-3 col-xl-5 col-lg-12">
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

    {{-- Time Log , Attendance --}}
    <div class="ot-card d-none d-lg-block mb-3">
        <x-attendance-timeline-component :row="$todays_attendance" />
    </div>
    {{-- / Time Log , Attendance --}}

    {{-- Summary , Leave, Appointment, Meeting --}}
    <div class="row g-y-16 mb-3">
        <div class="col-xxl-12 col-xl-12 col-lg-12">
            <div class="ot-card">
                <h3 class="card-title d-flex align-items-center justify-content-between gap-10">
                    <span>{{ _trans('common.Summary') }}</span>
                </h3>
                <div class="row g-y-16">
                    <div class="col-xxl-4 col-xl-4 col-lg-6">
                        {{-- Total Leave --}}
                        @include('dashboards.inc.leave_summary')
                    </div>

                    <div class="col-xxl-4 col-xl-4 col-lg-6">
                        {{-- Notice Board --}}
                        @include('dashboards.inc.notice_board')
                    </div>

                    <div class="col-xxl-4 col-xl-4 col-lg-6">
                        {{-- Holiday Calendar --}}
                        @include('dashboards.inc.holiday_calendar')
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- /Summary , Leave, Appointment, Meeting --}}


    {{-- Selfie Modal --}}
    @if (isEnabledSelfieBaseAttendance())
        @include('selfiebasedattendance::selfie_modal')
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
