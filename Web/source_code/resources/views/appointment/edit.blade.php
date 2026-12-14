@extends('layouts.app')
@section('title', @$title)
@section('content')
    <x-container :title="$formTitle" buttonTitle="Back" buttonRoute="{{ route('appointment.index') }}">
        <form action="{{ route('appointment.update', $appointment->id) }}" method="POST">
            @csrf
            @method('PUT')
            @include('appointment.form')
            <x-form.button></x-form.button>
        </form>
    </x-container>
@endsection

@push('script')
    <script>
        $(document).ready(function() {
            function syncGuestSection() {
                const checked = $('#attendy').is(':checked');
                $('#attendWrapper').toggleClass('d-none', !checked);
                if (!checked) {
                    $('#attendee-employee-select').val(null).trigger('change');
                }
            }
            $('#attendy').on('change', syncGuestSection);
            syncGuestSection();

            // Custom employee selection change handler
            const attendeeEmployeeSelect = document.getElementById('attendee-employee-select');
            if (attendeeEmployeeSelect) {
                $(attendeeEmployeeSelect).on('change', function() {
                    const selectedEmployees = $(this).val() || [];
                    loadSelectedAttendeeEmployees(selectedEmployees);
                });
            }

            // Preload selected attendee employees if any are selected initially
            const initiallySelected = $('#attendee-employee-select').val() || [];
            if (initiallySelected.length > 0) {
                loadSelectedAttendeeEmployees(initiallySelected);
            }

            // Function to load selected attendee employees
            function loadSelectedAttendeeEmployees(employeeIds) {
                const tbody = document.getElementById('attendee-employees-tbody');

                if (employeeIds.length === 0) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="1" class="text-center text-muted">
                                Select employees to see them here
                            </td>
                        </tr>
                    `;
                    return;
                }

                // Show loading state
                tbody.innerHTML = `
                    <tr>
                        <td colspan="1" class="text-center">
                            <div class="spinner-border spinner-border-sm" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            Loading selected employees...
                        </td>
                    </tr>
                `;

                // Make AJAX request to get employee details
                fetch('{{ route('appointment.employees-by-ids') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            employee_ids: employeeIds
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.employees && data.employees.length > 0) {
                            let html = '';
                            data.employees.forEach((employee, index) => {
                                const avatarUrl = employee.avatar || 'https://i.pravatar.cc/100?img=' +
                                    (index + 1);
                                html += `
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-16">
                                            <div class="d-flex align-items-center gap-16">
                                                <div class="employee_img flex-shrink-0">
                                                    <img class="img-fluid rounded-circle"
                                                        src="${avatarUrl}" alt="${employee.name}" width="44px">
                                                </div>
                                                <div class="user-name">
                                                    <h4 class="text-16 fw-bold text-capitalize mb-2">${employee.name}</h4>
                                                    <p class="text-14 fw-normal mb-0">${employee.designation ? employee.designation.title : 'Employee'}</p>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            `;
                            });
                            tbody.innerHTML = html;
                        } else {
                            tbody.innerHTML = `
                            <tr>
                                <td colspan="1" class="text-center text-muted">
                                    No employee details found
                                </td>
                            </tr>
                        `;
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        tbody.innerHTML = `
                        <tr>
                            <td colspan="1" class="text-center text-danger">
                                Error loading employee details. Please try again.
                            </td>
                        </tr>
                    `;
                    });
            }

            // Initialize Select2 for the attendee employee select
            if ($('#attendee-employee-select').length) {
                $('#attendee-employee-select').select2({
                    placeholder: 'Choose employees from any department',
                    allowClear: true,
                    width: '100%'
                });
            }
        });
    </script>
@endpush
