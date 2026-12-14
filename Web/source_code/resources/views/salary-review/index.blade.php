@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="row">
        <div class="col-xxl-12">
            <x-container :title="$title">
                <x-table :searchBox="false" :bulkAction="false" :exportOption="false" :showButton="false">
                    <x-slot name="filters">
                        <div class="form-group h-42 w-lg-100">
                            <input type="text" class="form-control" name="search"
                                placeholder="{{ _trans('common.Search Employee') }}" value="{{ request('search') }}">
                        </div>
                    </x-slot>

                    <table class="table table-bordered" id="table">
                        <thead class="thead">
                            <tr>
                                <th>{{ _trans('common.Employee') }}</th>
                                <th>{{ _trans('common.Department') }}</th>
                                <th>{{ _trans('common.Designation') }}</th>
                                <th>{{ _trans('common.Status') }}</th>
                                <th>{{ _trans('common.Joining Date') }}</th>
                                <th>{{ _trans('common.Review Date') }}</th>
                                <th>{{ _trans('common.Days Remaining') }}</th>
                                <th class="w-90">{{ _trans('common.Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="tbody">
                            @forelse ($users ?? [] as $user)
                                <tr>
                                    <td class="sticky-column">
                                        <x-form.user-info :id="$user->id" :image="@$user->avatar" :name="@$user->name"
                                            :employeeId="@$user->id" :designation="@$user->designation->title ?? 'N/A'" />
                                    </td>
                                    <td>{{ @$user->department->title ?? 'N/A' }}</td>
                                    <td>{{ @$user->designation->title ?? 'N/A' }}</td>
                                    <td>
                                        <x-common.badge :status="$user->status" />
                                    </td>
                                    <td>{{ formatDate(@$user->salaryConfig->joining_date) }}</td>
                                    <td>
                                        {{-- @dd($user) --}}
                                        <div class="d-flex flex-column gap-1">
                                            <span class="text-muted">
                                                <b>{{ $user->review_title }}</b>:
                                                {{ formatDate(@$user->review_date) }}
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <x-common.badge :status="$user->days_text" :data="[$user->days_text => $user->badge_variant]" />
                                    </td>
                                    <td class="text-center">
                                        <div class="dropdown dropdown-action">
                                            <button type="button" class="btn-dropdown" data-bs-toggle="dropdown"
                                                aria-expanded="false">
                                                <div class="icon-size-16 text-subtitle">
                                                    <x-common.icons name="settings" size="20" stroke-width="1.5" />
                                                </div>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <h4
                                                    class="text-16 text-title mb-18 fw-semibold border-0 border-bottom pb-10 border-style-dashed">
                                                    {{ _trans('common.Action') }}
                                                </h4>
                                                <a href="javascript:void(0)" class="dropdown-item profile"
                                                    data-bs-toggle="offcanvas" data-bs-target="#salaryReviewOffcanvas"
                                                    onclick="setReviewData({{ $user->id }}, '{{ $user->status }}', '{{ $user->review_date ?? '' }}', '{{ $user->review_type ?? '' }}')">
                                                    @if (strtolower($user->status) === 'permanent' || strtolower($user->status) === 'contract')
                                                        <x-common.icons name="calendar" class="text-title" size="16"
                                                            stroke-width="1.5" />
                                                        {{ $user->review_type === 'contract_end' ? _trans('common.Renew Contract') : _trans('common.Extend Date') }}
                                                    @else
                                                        <x-common.icons name="edit" class="text-title" size="16"
                                                            stroke-width="1.5" />
                                                        {{ _trans('common.Review') }}
                                                    @endif
                                                </a>
                                                <a href="{{ route('user.form', ['step' => 'salary-configuration', 'process_id' => encrypt($user->id)]) }}"
                                                    class="dropdown-item profile">
                                                    <x-common.icons name="credit-card" class="text-title" size="16"
                                                        stroke-width="1.5" />
                                                    {{ _trans('common.Salary Config') }}
                                                </a>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <x-table.empty :colspan="8" />
                            @endforelse
                        </tbody>
                    </table>

                    @if ($users->hasPages())
                        <div class="d-flex justify-content-end mt-3">
                            {{ $users->links() }}
                        </div>
                    @endif
                </x-table>
            </x-container>
        </div>
    </div>

    {{-- Salary Review Offcanvas --}}
    <div class="offcanvas offcanvas-end offcanvas_select2" tabindex="-1" id="salaryReviewOffcanvas"
        aria-labelledby="salaryReviewOffcanvasLabel">
        <div class="offcanvas-header">
            <h5 id="salaryReviewOffcanvasLabel" class="mb-0">{{ _trans('common.Salary Review Action') }}</h5>
            <button type="button" class="btn-close btn-canvas text-reset" data-bs-dismiss="offcanvas"
                aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            @include('salary-review.form')
        </div>
    </div>
@endsection

@push('script')
    <script>
        let currentUserId = null;
        let currentStatus = null;
        let currentReminderDate = null;
        let currentReviewType = null;

        function setReviewData(userId, status, reviewDate, reviewType) {
            currentUserId = userId;
            currentStatus = status;
            currentReminderDate = reviewDate;
            currentReviewType = reviewType;
        }

        // Helper function to initialize datepicker
        function initDatepicker($input, dateValue) {
            if (!$input.length) return;

            var input = $input[0];
            $input.val(dateValue || '');

            if (!input.datepicker && typeof Datepicker !== 'undefined') {
                var container = $input.closest('.tyne-datepicker-container')[0];
                input.datepicker = new Datepicker(input, {
                    container: container,
                    format: 'yyyy-mm-dd',
                    autoclose: true,
                    todayHighlight: false
                });
            }

            if (input.datepicker && dateValue) {
                input.datepicker.setDate(dateValue);
            }
        }

        $(document).ready(function() {
            var $offcanvas = $('#salaryReviewOffcanvas');

            // When offcanvas is shown
            $offcanvas.on('shown.bs.offcanvas', function() {
                // Set form data
                $('#modal_user_id').val(currentUserId);
                $('#modal_current_status').val(currentStatus);

                // Hide all option divs first
                $('#probation_options, #permanent_options, #contract_options').hide();
                $('#probation_extend_date_field, #permanent_extend_date_field').hide();
                $('#termination_fields').addClass('d-none');

                // Show appropriate options based on status
                if (currentStatus) {
                    var statusLower = currentStatus.toLowerCase().trim();

                    if (statusLower === 'probition' || statusLower === 'probation') {
                        $('#probation_options').show();
                        // Initialize select2 for probation
                        setTimeout(function() {
                            if (typeof $.fn.select2 !== 'undefined') {
                                $('#salaryReviewOffcanvas select').each(function() {
                                    if ($(this).hasClass('select2-hidden-accessible')) {
                                        $(this).select2('destroy');
                                    }
                                });
                                $('#salaryReviewOffcanvas select').select2({
                                    dropdownParent: $offcanvas
                                });
                            }
                        }, 50);
                    } else if (statusLower === 'permanent') {
                        $('#permanent_options').show();
                        // Initialize datepicker with current review date
                        setTimeout(function() {
                            if (currentReminderDate) {
                                initDatepicker($('#permanent_next_date'), currentReminderDate);
                            }
                        }, 50);
                    } else if (statusLower === 'contract') {
                        $('#contract_options').show();
                        // Initialize datepicker with current contract end date
                        setTimeout(function() {
                            if (currentReminderDate) {
                                initDatepicker($('#contract_end_date'), currentReminderDate);
                            }
                        }, 50);
                    }
                }
            });

            // When offcanvas is hidden - reset form
            $offcanvas.on('hidden.bs.offcanvas', function() {
                $('#salaryReviewForm')[0].reset();
                $('#probation_options, #permanent_options, #contract_options').hide();
                $('#probation_extend_date_field').hide();
                $('#termination_fields').addClass('d-none');
            });

            // Probation action change
            $(document).on('change', '#salary_review_probation_action', function() {
                var value = $(this).val();
                var today = new Date().toISOString().split('T')[0];

                // Hide all fields first
                $('#probation_extend_date_field').hide();
                $('#termination_fields').addClass('d-none');

                if (value === 'extend') {
                    $('#probation_extend_date_field').show();
                    if (currentReminderDate) {
                        initDatepicker($('#probation_next_reminder_date'), currentReminderDate);
                    }
                } else if (value === 'terminated') {
                    $('#termination_fields').removeClass('d-none');
                    initDatepicker($('#termination_notice_date'), today);
                    initDatepicker($('#termination_date'), today);
                } else {
                    var $dateInput = $('#probation_next_reminder_date');
                    $dateInput.val('');
                    if ($dateInput[0] && $dateInput[0].datepicker) {
                        $dateInput[0].datepicker.setDate({
                            clear: true
                        });
                    }
                }
            });

        });
    </script>
@endpush
