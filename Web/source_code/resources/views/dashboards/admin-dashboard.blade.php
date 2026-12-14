@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <div class="row mb-16 g-y-16">
        <div class="col-xxl-7 col-xl-12 col-lg-12">
            <div class="row g-y-16">

                <div class="col-lg-12">
                    {{-- Dashboard Heading --}}
                    @include('dashboards.inc.heading')
                    {{-- / Dashboard Heading --}}
                </div>

                <div class="col-xxl-6 col-xl-6 col-lg-12">
                    {{-- User Summary --}}
                    @include('dashboards.inc.company_info')
                    {{-- / User Summary --}}
                </div>

                <div class="col-xxl-6 col-xl-6 d-none d-lg-block">
                    {{-- Amount Summary --}}
                    @include('dashboards.inc.monthly_summary')
                    {{-- / Amo Summary --}}
                </div>

                <div class="col-lg-12">
                    {{-- Present Summary --}}
                    @include('dashboards.inc.summary')
                    {{-- / Present Summary --}}
                </div>
            </div>
        </div>
        <div class="col-xxl-5 col-xl-12">
            <div class="ot-card h-calc">
                {{-- Today Activity --}}
                @include('dashboards.inc.today_activity')
            </div>
        </div>
    </div>

    {{-- Today Attendance Summary --}}
    @include('dashboards.inc.today.attendance_summary')
    {{-- / Today Attendance Summary --}}


    <div class="row g-y-16 mb-16">

        {{-- Activity Feed --}}
        {{-- Remove this --}}
        <div class="col-xxl-4 col-xl-6">
            {{-- Notice Board --}}
            <div class="ot-card h-calc">
                @include('dashboards.inc.notice_board')
            </div>
        </div>
        {{-- / --}}

        {{-- Today Absent Employee --}}
        @include('dashboards.inc.today.absent_employee')
        {{-- / --}}

        {{-- Today late Employee --}}
        @include('dashboards.inc.today.late_employee')
        {{-- / --}}

        {{-- Today early leave --}}
        @include('dashboards.inc.today.early_leave_employee')
        {{-- / --}}
    </div>

@endsection

@push('script')
    <script>
        $(document).ready(function () {
            var isUserBreakRunning = "{{ attendanceStatus('break') }}";
            var checkIn = "{{ attendanceStatus('check_in') }}";
            var checkOut = "{{ attendanceStatus('check_out') }}";

            if (checkIn && checkOut || (!checkIn && !checkOut)) {
                $("#checkin_checkout").prop("disabled", false).prop("checked", true);
                $("#break_start_end").prop("disabled", true);
            }

            if (isUserBreakRunning) {
                $("#checkin_checkout").prop("disabled", true);
                $("#break_start_end").prop("disabled", false).prop("checked", true);
            }

            function toggleSections() {
                if ($('#checkin_checkout').is(':checked')) {
                    $('#checkInOrCheckOutSection').show();
                    $('#breakStarEndSection').hide();
                } else if ($('#break_start_end').is(':checked')) {
                    $('#checkInOrCheckOutSection').hide();
                    $('#breakStarEndSection').show();
                }
            }

            // Run on page load
            toggleSections();

            // Run on radio change
            $('input[name="dashboard_place_mode"]').on('change', toggleSections);
        });
    </script>
@endpush
