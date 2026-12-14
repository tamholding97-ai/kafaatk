<div class="today-activity">
    <div class="d-flex align-items-center justify-content-between gap-15 flex-wrap mb-20">
        <h3 class="card-title d-flex align-items-center gap-10 mb-0">
            <span>{{ _trans('common.Today Activity') }}</span>
        </h3>

        <ul class="nav nav-pills tab-style-4" id="pills-tab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="pills-check-tab" data-bs-toggle="pill" data-bs-target="#pills-check"
                    type="button" role="tab" aria-controls="pills-check" aria-selected="true">

                    <x-common.icons name="login2" class="" size="16" stroke-width="1.5" />
                    <span>{{ _trans('common.Check In') }}</span>

                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="pills-break-tab" data-bs-toggle="pill" data-bs-target="#pills-break"
                    type="button" role="tab" aria-controls="pills-break" aria-selected="false">
                    <x-common.icons name="time" class="" size="16" stroke-width="1.5" />
                    <span>{{ _trans('common.Break Time') }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="pills-leave-tab" data-bs-toggle="pill" data-bs-target="#pills-leave"
                    type="button" role="tab" aria-controls="pills-leave" aria-selected="false">

                    <x-common.icons name="export" class="" size="16" stroke-width="1.5" />
                    <span>{{ _trans('common.Leave') }}</span>
                </button>
            </li>

        </ul>
    </div>

    {{-- Tab Contents --}}
    <div class="tab-content" id="pills-tabContent">
        <div class="tab-pane fade show active" id="pills-check" role="tabpanel" aria-labelledby="pills-check-tab"
            tabindex="0">
            {{-- Check In --}}
            <div class="timeline max-height-335 overflow-y-auto hide-scroll mt-0 p-0 min-w-auto mb-0"
                id="todayCheckInActivity">
                @foreach ($todayPresents ?? [] as $present)
                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                        <a href="{{ route('user.profile', 'setting') }}" class="content m-0 p-0 flex-wrap gap-6">
                            <div class="user min-w-200">
                                <img src=" {{ @$present->user->avatar }}" alt="trustedhrm" width="40">
                                <div>
                                    <strong>{{ @$present->user->name }}</strong><br />
                                    <span>{{ @$present->user->department->title }}</span>
                                </div>
                            </div>

                            {{-- Time count Early or late --}}
                            <span
                                class="text-12 fw-semibold text-capitalize {{ $present->checkin_status == 'late' ? 'text-danger' : 'text-success' }}">
                                {{ $present->duration }}
                            </span>
                            {{-- /Time count Early or late --}}

                            <x-common.tyne-badge :variant="$present->variant" class="radius-6 fw-semibold">
                                <x-common.icons name="time" size="16" stroke-width="1.5" />
                                <span>{{ formatTime($present->check_in) }}</span>
                            </x-common.tyne-badge>

                        </a>
                    </div>
                @endforeach
            </div>
            {{--  --}}
        </div>

        <div class="tab-pane fade " id="pills-break" role="tabpanel" aria-labelledby="pills-break-tab" tabindex="0">
            {{-- Break In --}}
            <div class="timeline max-height-335 overflow-y-auto hide-scroll mt-0 p-0 min-w-auto mb-0"
                id="todayBreakActivity">
                @foreach ($todayBreaks ?? [] as $attendanceLog)
                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                        <a href="{{ route('user.profile', 'setting') }}" class="content m-0 p-0">
                            <div class="user">
                                <img src="{{ $attendanceLog['user']->avatar ?? '' }}" alt="trustedhrm" width="40">
                                <div>
                                    <strong>{{ $attendanceLog['user']->name ?? '' }}</strong><br />
                                    <span>{{ $attendanceLog['user']->department->title ?? '' }}</span>
                                </div>
                            </div>
                            <div class="d-flex gap-10 align-items-center">
                                <span class="text-subtitle text-12 fw-semibold text-capitalize">
                                    {{ formatTime($attendanceLog['start_time']) }} -
                                    {{ $attendanceLog['end_time'] ? formatTime($attendanceLog['end_time']) : '---' }}
                                </span>

                                <x-common.tyne-badge :data="['Absent' => 'warning']" :status="'Absent'" variant="warning"
                                    class="radius-6 fw-semibold">
                                    <x-common.icons name="time" class="" size="16" stroke-width="1.5" />
                                    <span>{{ $attendanceLog['difference'] ? number_format($attendanceLog['difference'], 2) . ' M' : '---' }}</span>
                                </x-common.tyne-badge>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
            {{--  --}}
        </div>

        <div class="tab-pane fade" id="pills-leave" role="tabpanel" aria-labelledby="pills-leave-tab" tabindex="0">
            <div class="timeline max-height-335 overflow-y-auto hide-scroll mt-0 p-0 min-w-auto mb-0">
                @foreach ($todayLeaves ?? [] as $leave)
                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                        <a href="{{ route('user.profile', 'setting') }}" class="content m-0 p-0">
                            <div class="user">
                                <img src=" {{ $leave->avatar }}" alt="trustedhrm" width="40">
                                <div>
                                    <strong>{{ $leave->name }}</strong><br />
                                    <span>{{ $leave->department?->title ?? '—' }}</span>
                                </div>
                            </div>
                            <x-common.tyne-badge :data="['On leave' => 'info']" :status="'On leave'" variant="info" />
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    {{-- / --}}
</div>
