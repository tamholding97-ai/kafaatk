<div class="check-in-modal modal  lead-modal" id="lead-modal" aria-labelledby="modalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content data">
            <div class="modal-header modal-header-style mb-3">
                <h5 class="modal-title text-white">{{ attendanceStatus('break') ? _trans('common.Break') : @$title }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="las la-times"></i>
                </button>
            </div>
            <div class="modal-body position-relative">
                {{-- Start radio switch --}}
                <x-radio-switch checkId="modal_check" breakId="modal_break" leaveId="modal_leave"
                    name="modal_place_mode" />
                {{-- End radio switch --}}

                {{-- Clock & Date --}}
                @include('attendance.clock')
                {{-- Clock & Date --}}

                {{-- Start Check In/Out --}}
                <div id="modalCheckInOrCheckOutSection" style="display: none;">
                    @include('attendance.check-in-out', ['modal' => '_modal'])
                </div>
                {{-- End Check In/Out --}}

                {{-- Start break start buttons --}}
                <div id="modalBreakStarEndSection" style="display: none;">
                    @include('attendance.break-start-end')
                </div>
                {{-- End break start buttons --}}

                {{-- Start leave apply section --}}
                <div id="modalLeaveApplySection" style="display: none;">
                    @include('attendance.leave-apply')
                </div>
                {{-- End leave apply section --}}
            </div>
        </div>
    </div>
</div>

{{-- Selfie Modal --}}
@if (isEnabledSelfieBaseAttendance())
    @include('attendance.selfie-modal')
@endif

<script src="{{ asset('assets/js/attendance/attendance.js') }}"></script>
<script src="{{ asset('assets/js/attendance/break.js') }}"></script>
<script src="{{ asset('assets/js/attendance/leave.js') }}"></script>

<script>
    $(document).ready(function() {
        $('.btn-close').on('click', function() {
            var $textarea = $(".late_or_early_reason_modal");

            // Check if it exists
            if ($textarea.length) {
                $textarea.removeClass("late_or_early_reason_modal")
                    .addClass("late_or_early_reason")
                    .hide();
            }
        });

        // Attendance functionality
        var isUserBreakRunning = "{{ attendanceStatus('break') }}";
        var checkIn = "{{ attendanceStatus('check_in') }}";
        var checkOut = "{{ attendanceStatus('check_out') }}";

        if (checkIn && checkOut || (!checkIn && !checkOut)) {
            $("#modal_check").prop("disabled", false).prop("checked", true);
            $("#modal_break").prop("disabled", true);
            $("#modal_leave").prop("disabled", false);
        }

        if (isUserBreakRunning) {
            $("#modal_check").prop("disabled", true);
            $("#modal_break").prop("disabled", false).prop("checked", true);
            $("#modal_leave").prop("disabled", true);
        }

        function toggleSections() {
            if ($('#modal_check').is(':checked')) {
                $('#modalCheckInOrCheckOutSection').show();
                $('#modalBreakStarEndSection').hide();
                $('#modalLeaveApplySection').hide();
            } else if ($('#modal_break').is(':checked')) {
                $('#modalCheckInOrCheckOutSection').hide();
                $('#modalBreakStarEndSection').show();
                $('#modalLeaveApplySection').hide();
            } else if ($('#modal_leave').is(':checked')) {
                $('#modalCheckInOrCheckOutSection').hide();
                $('#modalBreakStarEndSection').hide();
                $('#modalLeaveApplySection').show();
            }
        }

        // Run on page load
        toggleSections();

        // Run on radio change
        $('input[name="modal_place_mode"]').on('change', toggleSections);
    });
</script>
