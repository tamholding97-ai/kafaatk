<form method="POST"
    action="{{ @$user->id ? route('user.update.employee_setup', @$user->id) : route('user.store.employee_setup') }}"
    class="" enctype="multipart/form-data" autocomplete="off">
    @csrf
    @if (@$user->id)
        @method('put')
    @endif

    {{-- Hidden input --}}
    <input type="hidden" name="profile_percentage" class="profile_percentage">

    <div class="tab h-calc-100 {{ request()->has('step') && request('step') !== 'employee-setup' ? 'd-none' : '' }}"
        id="employeeSetup">
        <div class="row">
            <div class="col-lg-12">
                <h3 class="card-title d-flex align-items-center gap-10 mb-40 pb-10 border-bottom">
                    <span>{{ _trans('common.Employee Setup') }}</span>
                </h3>
            </div>
        </div>

        <div class="row g-y-16">
            <x-form.input column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" name="name" label="Employee Name"
                required="true" value="{{ @$user->name }}"></x-form.input>
            <x-form.input column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" name="email" type="email"
                label="Email Address" required="true" value="{{ @$user->email }}"></x-form.input>
            <x-form.input column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" name="phone" label="Phone" required="true"
                value="{{ @$user->phone }}"></x-form.input>
            <x-form.input column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" name="employee_id" label="Employee ID"
                required="true" value="{{ @$user->employee_id }}"></x-form.input>

            <x-form.select column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" name="job_type" label="Job Type"
                required="true">
                <option value="full_time" {{ old('job_type', @$user->job_type) == 'full_type' ? 'selected' : '' }}>Full
                    Time</option>
                <option value="part_time" {{ old('job_type', @$user->job_type) == 'part_time' ? 'selected' : '' }}>Part
                    Time</option>
            </x-form.select>

            <div class="col-xxl-6 col-xl-6 col-lg-12 col-md-12">
                <x-form.tyne-datepicker type="date" label="{{ _trans('common.Joining Date') }}" name="joining_date"
                    value="{{ old('joining_date', @$user->salaryConfig->joining_date) }}" required="true"
                    column="" />
            </div>

            <div class="col-xxl-6 col-xl-6 col-lg-12 col-md-12">
                <div class="d-flex align-items-center justify-content-between">
                    <label class="form-label">
                        {{ _trans('common.Department') }} <span class="text-danger">*</span>
                    </label>
                    <button class="create-btn" type="button" data-bs-toggle="offcanvas"
                        data-bs-target="#department_create" aria-controls="offcanvasRight">
                        <div class="icon icon-size-20 text-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24"
                                fill="none">
                                <path d="M6 12h12M12 18V6" stroke="currentColor" stroke-width="1.5"
                                    stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </div>
                        <span> Create</span>
                    </button>
                </div>

                <select name="department_id" class="form-select select2" id="departmentId"
                    data-placeholder="{{ _trans('common.Choose One') }}">
                    <option value=""></option>
                    @foreach ($departments ?? [] as $department)
                        <option value="{{ $department->id }}"
                            {{ old('department_id', @$user->department_id) == $department->id ? 'selected' : '' }}>
                            {{ $department->title }}
                        </option>
                    @endforeach
                </select>
                @if ($errors->has('department_id'))
                    <span class="error text-danger">
                        {{ $errors->first('department_id') }}
                    </span>
                @endif
            </div>
            <div class="col-xxl-6 col-xl-6 col-lg-12 col-md-12">
                <div class="d-flex align-items-center justify-content-between">
                    <label class="form-label">
                        {{ _trans('common.Designation') }} <span class="text-danger">*</span>
                    </label>
                    <button class="create-btn" type="button" data-bs-toggle="offcanvas"
                        data-bs-target="#designation_create" aria-controls="offcanvasRight">
                        <div class="icon icon-size-20 text-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24"
                                fill="none">
                                <path d="M6 12h12M12 18V6" stroke="currentColor" stroke-width="1.5"
                                    stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </div>
                        <span> {{ _trans('common.Create') }}</span>
                    </button>
                </div>
                <select name="designation_id" class="form-select select2" id="designationId"
                    data-placeholder="{{ _trans('common.Choose One') }}">
                    <option value=""></option>
                    @foreach ($designations ?? [] as $designation)
                        <option value="{{ $designation->id }}"
                            {{ old('designation_id', @$user->designation_id) == $designation->id ? 'selected' : '' }}>
                            {{ $designation->title }}
                        </option>
                    @endforeach
                </select>
                @if ($errors->has('designation_id'))
                    <span class="error text-danger">
                        {{ $errors->first('designation_id') }}
                    </span>
                @endif
            </div>
            <div class="col-xxl-6 col-xl-6 col-lg-12 col-md-12">
                <div class="d-flex align-items-center justify-content-between">
                    <label class="form-label">
                        {{ _trans('common.Duty Schedule') }} <span class="text-danger">*</span>
                    </label>
                    <button class="create-btn" type="button" data-bs-toggle="offcanvas"
                        data-bs-target="#dutyScheduleCreate" aria-controls="offcanvasRight">
                        <div class="icon icon-size-20 text-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32"
                                viewBox="0 0 24 24" fill="none">
                                <path d="M6 12h12M12 18V6" stroke="currentColor" stroke-width="1.5"
                                    stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </div>
                        <span> {{ _trans('common.Create') }}</span>
                    </button>
                </div>
                <select name="duty_schedule_id" class="form-select select2" id="dutyScheduleId">
                    <option value="">{{ _trans('common.Choose One') }}</option>
                    @foreach ($dutySchedules ?? [] as $dutySchedule)
                        <option value="{{ $dutySchedule->id }}"
                            {{ old('duty_schedule_id', @$user->dutySchedules ? collect($user->dutySchedules)->first()?->id : null) == $dutySchedule->id ? 'selected' : '' }}>
                            {{ $dutySchedule->shift }}
                        </option>
                    @endforeach
                </select>
                @if ($errors->has('duty_schedule_id'))
                    <span class="error text-danger">
                        {{ $errors->first('duty_schedule_id') }}
                    </span>
                @endif
            </div>
            @if (@$user->role->slug == 'super-admin')
                <input type="hidden" name="role_id" value="{{ $user->role_id }}">
            @else
                <x-form.select column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" name="role_id" label="Role"
                    required="true" class="select2">
                    <option value="">{{ _trans('common.Choose One') }}</option>
                    @foreach ($roles ?? [] as $role)
                        <option value="{{ $role->id }}"
                            {{ old('role_id', @$user->role_id) == $role->id ? 'selected' : '' }}>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </x-form.select>
            @endif

            <x-form.select column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" name="attendance_method[]"
                label="Attendance Method" required="true" :multiple="true" class="select2">
                @foreach ($attendance_methods ?? [] as $name => $value)
                    @php
                        $selectedValues =
                            old('attendance_method') ??
                            ($user->attendanceConfig->attendance_method ?? ([] ?? ['normal_attendance']));
                    @endphp

                    <option value="{{ $value }}" {{ in_array($value, $selectedValues) ? 'selected' : '' }}>
                        {{ $name }}
                    </option>
                @endforeach
            </x-form.select>

            <x-form.select column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" name="status" label="Status"
                required="true" class="select2">
                @foreach ($statuses ?? [] as $key => $value)
                    <option value="{{ $key }}"
                        {{ old('status', $key) == @$user->status ? 'selected' : '' }}>
                        {{ $value }}
                    </option>
                @endforeach
            </x-form.select>
        </div>

        @if (!@$user)
            <div class="col-12 mt-3">
                <p class="text-warning">{{ _trans('common.Default Password: 12345678') }}</p>
            </div>
        @endif

        <input type="hidden" name="next_step" value="official-setup">

        <div class="d-flex gap-20 justify-content-end flex-wrap pt-20 mt-20">
            <button type="submit" class="btn-primary-fill">{{ _trans('common.Next Step') }}</button>
        </div>
    </div>
</form>
