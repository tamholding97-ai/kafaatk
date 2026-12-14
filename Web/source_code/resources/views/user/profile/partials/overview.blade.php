{{-- User Related Info --}}
<div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20 mb-30">
    <div class="user-related-info-item d-flex align-items-center gap-10">
        <div class="contents">
            <p class="paragraph mb-6 text-title">{{ _trans('common.Annual Leave') }}</p>
            <h6 class="title fw-bold mb-0">{{ $leaveSummary['annual_leave'] }} {{ _trans('common.Days') }}</h6>
        </div>
    </div>
    <span class="line-style"></span>
    <div class="user-related-info-item d-flex align-items-center gap-10">
        <div class="contents">
            <p class="paragraph mb-6 text-title">{{ _trans('common.Total Taken') }}</p>
            <h6 class="title fw-semibold mb-0">{{ $leaveSummary['total_taken'] }} {{ _trans('common.Days') }}</h6>
        </div>
    </div>
    @foreach ($leaveSummary['types'] ?? [] as $leave)
        <span class="line-style"></span>
        <div class="user-related-info-item d-flex align-items-center gap-10">
            <div class="contents">
                <p class="paragraph mb-6 text-title">{{ $leave['type'] }}</p>
                <h6 class="title fw-semibold mb-0">{{ $leave['approved_days'] }} / {{ $leave['assigns_days'] }}
                    {{ _trans('common.Days') }}</h6>
            </div>
        </div>
    @endforeach
    <span class="line-style"></span>
    <div class="user-related-info-item d-flex align-items-center gap-10">
        <div class="contents">
            <p class="paragraph mb-6 text-title">{{ _trans('common.Pending Leave') }}</p>
            <h6 class="title fw-semibold mb-0">{{ $leaveSummary['pending_leave'] }} {{ _trans('common.Days') }}</h6>
        </div>
    </div>
</div>

{{-- Attendance Timeline --}}
<div class="border p-3 mb-24 rounded-3 overflow-y-auto">
    <x-attendance-timeline-component :row="@$user->attendance" />
</div>
{{-- /Attendance Timeline --}}

{{-- Professional info --}}
<div class="row p-2 g-y-20 bg-primary rounded-3 m-1 mb-20">
    <div class="col-lg-12">
        <div class="professional-info mb-30">
            <h3 class="card-title">{{ _trans('common.Professional info') }}</h3>
            <div class="listing-wrapper column-count-3 ml-20 mr-20">

                <x-profile.item title="Phone" icon="call" class="mb-8" value="{{ @$user->phone ?? 'N/A' }}" />

                <x-profile.item title="Joined" icon="calendar" class="mb-8"
                    value="{{ formatDate(@$user->salaryConfig->joining_date) ?? 'N/A' }}" />

                <x-profile.item title="Employee Status" icon="chart-analytics" class="mb-8"
                    value="{{ @$user->status ?? 'N/A' }}" />

                <x-profile.item title="Designation" icon="export" class="mb-8"
                    value="{{ @$user->designation->title ?? 'N/A' }}" />

                <x-profile.item title="Reporting Manager" icon="chart" class="mb-8"
                    value="{{ @$user->manager->name ?? 'N/A' }}" />

                @if (isModuleActive('MultiShift'))
                    @foreach ($row->attendanceConfig->dutySchedules as $dutySchedule)
                        <p
                            class="position-relative text-12 fw-medium text-capitalize text-subtitle mb-0 max-w-200 text-wrap">
                            {{ $dutySchedule->shift }}
                            ({{ formatTime($dutySchedule->start_time) }}
                            -
                            {{ formatTime($dutySchedule->end_time) }})
                        </p>
                        <x-profile.item title="Shift" icon="personalcard" class="mb-8"
                            value="{{ $dutySchedule->shift }} ({{ formatTime($dutySchedule->start_time) }} - {{ formatTime($dutySchedule->end_time) }})" />
                    @endforeach
                @else
                    <x-profile.item title="Shift" icon="personalcard" class="mb-8"
                        value="{{ @$user->attendanceConfig->dutySchedules[0]->shift }} ({{ formatTime(@$user->attendanceConfig->dutySchedules[0]->start_time) }} - {{ formatTime(@$user->attendanceConfig->dutySchedules[0]->end_time) }})" />
                @endif

                <x-profile.item title="Payslip Type" icon="dollar-circle" class="mb-8"
                    value="{{ @$user->salaryConfig->payslip_type ?? 'N/A' }}" />

                <x-profile.item title="Department" icon="document-copy" class="mb-8"
                    value="{{ @$user->department->title }}" />

                <x-profile.item title="Gender" icon="user-profile" class="mb-8" value="{{ @$user->gender }}" />

                <x-profile.item title="Blood Group" icon="sun" class="mb-8"
                    value="{{ @$user->personalInfo->blood_group }}" />


                <x-profile.item title="Country" icon="location1" class="mb-8"
                    value="{{ @$user->personalInfo->country->name }}" />

                <x-profile.item title="Religion" icon="location5" class="mb-8"
                    value="{{ @$user->personalInfo->religion }}" />

                <x-profile.item title="Marital Status" icon="calendar_play" class="mb-8"
                    value="{{ @$user->personalInfo->marital_status }}" />

                <x-profile.item title="Date of Birth" icon="calendar" class="mb-8"
                    value="{{ formatDate(@$user->personalInfo->birth_date) }}" />

                <x-profile.item title="Address" icon="location" class="mb-8"
                    value="{{ @$user->personalInfo->address }}" />

            </div>
        </div>
    </div>
</div>
{{-- /Professional info --}}

{{-- Contract info --}}
<div class="row p-2 g-y-20  bg-primary rounded-3 m-1">
    <div class="col-lg-6">
        <div class="contract-info mb-30">
            <h3 class="card-title">Contract Info</h3>
            <div class="listing-wrapper column-count-2 column-gap-10 ml-20 mr-20">
                <x-profile.item title="Contract Start" icon="calendar" class="mb-6"
                    value="{{ formatDate(@$user->salaryConfig->contract_start_date) }}" />

                <x-profile.item title="Contract End" icon="calendar" class="mb-6"
                    value="{{ formatDate(@$user->salaryConfig->contract_end_date) }}" />

                <x-profile.item title="Late Check In" icon="timer_circle" class="mb-6"
                    value="{{ @$user->salaryConfig->late_check_in }} {{ _trans('common.Days') }}" />

                <x-profile.item title="Late Check out" icon="timer_circle" class="mb-6"
                    value="{{ @$user->salaryConfig->early_check_out }} {{ _trans('common.Days') }}" />

                <x-profile.item title="Extra Leave" icon="export" class="mb-6"
                    value="{{ @$data['profile']->original['data']['monthly_leave'] }} {{ _trans('common.Days') }}" />

                <x-profile.item title="Monthly Leave" icon="calendar" class="mb-6"
                    value="{{ @$user->salaryConfig->monthly_leave }} {{ _trans('common.Days') }}" />

            </div>
        </div>
    </div>
    <div class="col-lg-6">
        {{-- award --}}
        <div class="award-info">
            <h3 class="card-title">Award </h3>
            <div class="award-list d-flex flex-wrap gap-15">
                @foreach ($awards ?? [] as $award)
                    <div class="award-item max-w-80">
                        <img src="{{ getFilePath($award->type->badge) }}" alt="{{ $award->type->name }}"
                            title="{{ $award->type->name }}" class="img-fluid">
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
{{-- /Contract info --}}
