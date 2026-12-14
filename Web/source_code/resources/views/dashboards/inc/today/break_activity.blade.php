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

                <x-common.tyne-badge :data="['Absent' => 'warning']" :status="'Absent'" variant="warning" class="radius-6 fw-semibold">
                    <x-common.icons name="time" class="" size="16" stroke-width="1.5" />
                    <span>{{ $attendanceLog['difference'] ? number_format($attendanceLog['difference'], 2) . ' M' : '---' }}</span>
                </x-common.tyne-badge>
            </div>
        </a>
    </div>
@endforeach
