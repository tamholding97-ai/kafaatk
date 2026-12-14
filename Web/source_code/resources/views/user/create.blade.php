@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="ot-card mb-3 d-none d-xl-block">
        <div class="col-lg-12">
            <div class="d-flex justify-content-between align-items-center gap-20 flex-wrap">
                <div class="profile-menu">
                    <div class="profile-menu-item d-flex align-items-center gap-10">
                        <div class="user-profile-photo">
                            <img class="img-fluid rounded-circle w-100 h-100 object-fit-cover"
                                src="{{ @$user->avatar ?? asset('assets/images/avatars/default.webp') }}" width="60"
                                alt="profile image" />
                        </div>
                        <div class="contents">
                            <h2 class="title fw-semibold text-20 pb-6">{{ @$user->name ?? 'New Employee' }}</h2>
                            <p class="paragraph m-0">{{ @$user->email ?? '---' }}</p>
                        </div>
                    </div>
                    <div class="profile-menu-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <p class="paragraph">{{ _trans('common.Employee ID') }}</p>
                            <h6 class="title fw-semibold">{{ @$user->employee_id ?? '---' }}</h6>
                        </div>
                    </div>
                    <div class="profile-menu-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <p class="paragraph">{{ _trans('common.Role') }}</p>
                            <h6 class="title fw-semibold">{{ @$user->role->name ?? '---' }}</h6>
                        </div>
                    </div>
                    <div class="profile-menu-item d-flex align-items-center gap-10 d-none d-xl-flex">
                        <div class="contents">
                            <p class="paragraph">{{ _trans('common.Phone Number') }}</p>
                            <h6 class="title fw-semibold">{{ @$user->phone ?? '---' }}</h6>
                        </div>
                    </div>
                    <div class="profile-menu-item d-flex align-items-center gap-10 d-none d-xxl-flex">
                        <div class="contents">
                            <p class="paragraph">{{ _trans('common.Department') }}</p>
                            <h6 class="title fw-semibold">{{ @$user->department->title ?? '---' }}</h6>
                        </div>
                    </div>
                    <div class="profile-menu-item d-flex align-items-center gap-10 d-none d-xxl-flex">
                        <div class="contents">
                            <p class="paragraph">{{ _trans('common.Joining Date') }}</p>
                            <h6 class="title fw-semibold">
                                {{ @$user->salaryConfig->joining_date ? formatDate($user->salaryConfig->joining_date) : '---' }}
                            </h6>
                        </div>
                    </div>
                    <div class="profile-menu-item d-flex align-items-center gap-10 d-none d-xxl-flex">
                        <div class="contents">
                            <p class="paragraph">{{ _trans('common.Duty Schedule') }}</p>
                            <h6 class="title fw-semibold">
                                {{ @$user->dutySchedules?->first()->shift ?? '---' }}
                                ({{ formatTime(@$user->dutySchedules?->first()->start_time) }}
                                -
                                {{ formatTime(@$user->dutySchedules?->first()->end_time) }})
                            </h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- /Profile --}}

    {{-- Form --}}
    <div class="card ot-card mb-24">
        <div class="row g-x-50">
            <div class="col-xxl-3 col-xl-4 col-lg-5 col-md-5 col-sm-6">
                @include('user.form.sidebar')
            </div>
            <div class="col-xxl-9 col-xl-8 col-lg-7 col-md-7 col-sm-6 border-left rtl-border-right pl-20">
                @include('user.form.employee-setup-step')
                @include('user.form.official-step')
                @include('user.form.personal-step')
                @include('user.form.personal-document-step')
                @include('user.form.salary-configuration-step')
            </div>
        </div>
    </div>
    {{-- /Form --}}

    {{-- Department Create --}}
    <div class="offcanvas offcanvas-end offcanvas_select2 over-flow-hidden" tabindex="-1" id="department_create"
        aria-labelledby="offcanvasRightLabel">
        <div class="offcanvas-header">
            <h5 id="offcanvasRightLabel" class="mb-0">{{ _trans('common.Add New Department') }}</h5>
            <button type="button" class="btn-close btn-canvas text-reset" data-bs-dismiss="offcanvas"
                aria-label="Close"></button>
        </div>

        <div class="offcanvas-body" id="formBody">
            <form id="createDepartmentForm" action="{{ route('user.department.create') }}" method="post"
                class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-92">
                @csrf
                <div class="row g-y-20 mb-30">
                    <x-form.input column="col-md-12" name="title" label="Title" required></x-form.input>
                    <x-form.select column="col-md-12" name="status" label="Status">
                        <option value="1">{{ _trans('common.Active') }}</option>
                    </x-form.select>
                </div>
                {{-- Form Buttons --}}
                <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
                    <div class="mx-4">
                        <x-form.button></x-form.button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    {{-- / Department Create --}}

    {{-- Designation Create --}}
    <div class="offcanvas offcanvas-end offcanvas_select2 over-flow-hidden" tabindex="-1" id="designation_create"
        aria-labelledby="offcanvasRightLabel">
        <div class="offcanvas-header">
            <h5 id="offcanvasRightLabel" class="mb-0">{{ _trans('common.Add New Designation') }}</h5>
            <button type="button" class="btn-close btn-canvas text-reset" data-bs-dismiss="offcanvas"
                aria-label="Close"></button>
        </div>

        <div class="offcanvas-body" id="formBody">
            <form id="createDesignationForm" action="{{ route('user.designation.create') }}" method="post"
                class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-92">
                @csrf
                <div class="row g-y-20 mb-30">
                    <x-form.input column="col-md-12" name="title" label="Title" required></x-form.input>

                    <x-form.select column="col-md-12" name="status" label="Status">
                        <option value="1">{{ _trans('common.Active') }}</option>
                    </x-form.select>

                </div>
                {{-- Form Buttons --}}
                <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
                    <div class="mx-4">
                        <x-form.button></x-form.button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    {{-- / Designation Create --}}

    {{-- Duty Schedule Create --}}
    <div class="offcanvas offcanvas-end offcanvas_select2 over-flow-hidden" tabindex="-1" id="dutyScheduleCreate"
        aria-labelledby="offcanvasRightLabel">
        <div class="offcanvas-header">
            <h5 id="offcanvasRightLabel" class="mb-0">{{ _trans('common.Add New Duty Schedule') }}</h5>
            <button type="button" class="btn-close btn-canvas text-reset" data-bs-dismiss="offcanvas"
                aria-label="Close"></button>
        </div>

        <div class="offcanvas-body" id="formBody">
            <form id="createDutyScheduleForm" action="{{ route('user.duty_schedule.create') }}" method="post"
                class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-92">
                @csrf
                <div class="row g-y-20 mb-30">
                    @csrf

                    <x-form.input column="col-md-12" name="shift" label="Shift" required></x-form.input>
                    <x-form.input column="col-md-12" name="consider_time" label="Consider Time" type="number"
                        max="60" min="0" value="0"></x-form.input>

                    <x-form.input column="col-md-12" name="start_time" label="Start Time" type="time"
                        value="{{ now()->format('H:i') }}" required></x-form.input>

                    <x-form.input column="col-md-12" name="end_time" label="End Time" type="time"
                        value="{{ now()->format('H:i') }}" required></x-form.input>

                    <x-form.select column="col-md-12" label="Schedule End" name="end_on_same_date" :required="true">
                        <option value="1"
                            {{ old('end_on_same_date', @$dutySchedule->end_on_same_date) == 1 ? 'selected' : '' }}>
                            {{ _trans('common.Same date') }}
                        </option>
                        <option value="0"
                            {{ old('end_on_same_date', @$dutySchedule->end_on_same_date) == 0 ? 'selected' : '' }}>
                            {{ _trans('common.Next date') }}
                        </option>
                    </x-form.select>

                    <x-form.select column="col-md-12" name="status" label="Status" required>
                        <option value="1">{{ _trans('common.Active') }}</option>
                    </x-form.select>

                </div>
                {{-- Form Buttons --}}
                <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
                    <div class="mx-4">
                        <x-form.button></x-form.button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    {{-- / Duty Schedule Create --}}

    @includeWhen(isModuleActive('AreaBasedAttendance'), 'areabasedattendance::location.location_picker_modal')

@endsection

@push('script')
    <script
        src="https://maps.googleapis.com/maps/api/js?libraries=geometry,places&key={{ @globalSetting('google_map_key', 'integration') }}">
    </script>

    @if (isModuleActive('AreaBasedAttendance'))
        <script src="{{ Module::asset('areabasedattendance:js/app.js') }}"></script>
    @endif

    @include('user.form.scripts.createDepartment')
    @include('user.form.scripts.createDesignation')
    @include('user.form.scripts.createDutySchedule')
    @include('user.form.scripts.dutyCalender')
    @include('user.form.scripts.fieldsCalculation')

    <script>
        $(document).ready(function() {
            // For IP address
            $('#is_free_ip').on('change', function() {
                var selectedValue = $(this).val();

                if (selectedValue == '0') {
                    $('#ip_address_div').removeClass('d-none');
                } else {
                    $('#ip_address_div').addClass('d-none');
                }
            }).trigger('change'); // 👈 Trigger on page load

            // For location binding
            $('#is_free_location').on('change', function() {
                var selectedLocationValue = $(this).val();

                if (selectedLocationValue == '0') {
                    $('#location_div').removeClass('d-none');
                } else {
                    $('#location_div').addClass('d-none');
                }
            }).trigger('change'); // 👈 Trigger on page load
        });
    </script>

    @include('user.form.scripts.profileChartJs')
@endpush
