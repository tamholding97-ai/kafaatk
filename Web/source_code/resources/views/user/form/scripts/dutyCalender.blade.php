<!-- Include FullCalendar and its plugins -->
<script src="{{ asset('assets/plugins/fullcalendar/fullcalendar.js') }}"></script>

<script>
    let isEditPermission = `{{ hasPermission('duty_calendar_update') }}`;

    let calendarInitialized = false;
    let initialRender = true;

    $(document).ready(function() {
        searchDutyCalendar();
    })
    // Add duty calendar
    $('#btn_generate').click(function() {
        $('#addDutyCalendarModal').modal('show');
        $(".modal-barkdrop").remove();
        syncEmployeeSelection();
    });

    $(document).ready(function() {
        // Show the modal when it has validation errors
        @if (request('step') === 'duty-calender' && $errors->has('employee_id') && $errors->has('date_range'))
            $('#addDutyCalendarModal').modal('show');
        @endif

        // Update event
        $('#duty_calendar_update_form').on('submit', function(event) {
            event.preventDefault();

            var formData = $(this).serialize();

            $.ajax({
                url: $(this).attr('action'),
                type: 'POST',
                data: formData,
                success: function(response) {
                    $('#editDutyCalendarModal').modal('hide');
                    $(".modal-barkdrop").remove();

                    // Get the current view
                    let currentView = $('#duty_calendar').fullCalendar('getView');
                    let month = currentView.title.split(' ')[0];
                    let year = currentView.start.clone().format('YYYY');

                    if (month === 'January' && currentView.start.month() === 11) {
                        year = currentView.start.clone().add(1, 'years').format('YYYY');
                    }

                    fetchDutyCalendar($("#employee_id").val(), month, year);
                },
                error: function() {
                    alert('There was an error while updating the event.');
                }
            });
        });
    });

    // Hide employee section when select department
    function selectDepartment() {
        let departmentId = $('select[name="department_id"]').val();
        if (departmentId) {
            $('#employee_section').addClass('d-none');
        } else {
            $('#employee_section').removeClass('d-none');
        }
    }

    function syncEmployeeSelection() {
        var selectedEmployeeId = $('#employee_id').val();
        $('#add_duty_calendar_form').find('.text-danger').hide();

        $('#addDutyCalendarModal').find('select[name="employee_id"]').val(selectedEmployeeId).trigger('change');
    }

    function searchDutyCalendar() {
        let employeeId = `{{ @$user->id }}`;

        if (!calendarInitialized) {
            initDutyCalendar();
        }

        let currentView = $('#duty_calendar').fullCalendar('getView');

        // Extract month and year from the title directly
        let title = currentView.title; // "January 2025"
        let month = title.split(' ')[0]; // "January"
        let year = title.split(' ')[1]; // "2025"

        if (employeeId) {
            fetchDutyCalendar(employeeId, month, year);
        }
    }

    function initDutyCalendar() {
        if (!calendarInitialized) {
            $('#duty_calendar').fullCalendar({
                editable: false,
                selectable: true,
                dayClick: function(date, jsEvent, view) {
                    console.log("day");
                },
                eventClick: function(event) {
                    if (!isEditPermission) {
                        Toast.fire({
                            icon: 'warning',
                            title: `{{ _trans('common.You do not have permission to edit!') }}`,
                            timer: 1500,
                        });

                        return false;
                    }

                    if (event.leave_id || !event.is_editable) {
                        return false;
                    }

                    $('#editDutyCalendarModal').modal('show');
                    $('#weekendCheckboxContainer').addClass('d-none');
                    $('#holidayCheckboxContainer').addClass('d-none');
                    $('#makeWeekend').addClass('d-none');

                    $('#duty_calendar_id').val(event.id);
                    $('#duty_schedule_id').val(event.duty_schedule_id).trigger('change');

                    if (event.duty_schedule_id) {
                        $('#makeWeekend').removeClass('d-none');
                    } else {
                        $('#make_weekend').prop('checked', false);
                    }

                    if (event.is - weekend == 1) {
                        $('#weekendCheckboxContainer').removeClass('d-none');
                        $('#isWeekend').prop('checked', true);
                        $('#isWeekend').val(event.is - weekend);
                        $('#is-weekend').val(1);
                    } else {
                        $('#isWeekend').prop('checked', false);
                        $('#is-weekend').val(0);
                    }

                    if (event.holiday_id) {

                        $('#holidayCheckboxContainer').removeClass('d-none');
                        $('#isHoliday').prop('checked', true);
                        $('#holiday_label').text(event.holiday_title);
                        $('#holiday_id').val(event.holiday_id);

                        $('#makeWeekend').addClass('d-none');
                        $('#make_weekend').prop('checked', false);
                    } else {
                        $('#isHoliday').prop('checked', false);
                        $('#holiday_id').val('');
                    }
                },
                viewRender: function(view, element) {
                    let employeeId = $("#employee_id").val();
                    let month = view.title.split(' ')[0];
                    let year = view.start.clone().format('YYYY');

                    if (month === 'January' && view.start.month() === 11) {
                        year = view.start.clone().add(1, 'years').format('YYYY');
                    }

                    if (initialRender) {
                        initialRender = false;
                        return;
                    }

                    if (employeeId && month && year) {
                        fetchDutyCalendar(employeeId, month, year);
                    }
                },
            });

            calendarInitialized = true;
        }
    }

    function fetchDutyCalendar(employeeId, month, year) {
        initDutyCalendar();

        let calendar = $('#duty_calendar').fullCalendar();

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
                alert('There was an error while fetching events.');
            }
        });
    }
</script>
