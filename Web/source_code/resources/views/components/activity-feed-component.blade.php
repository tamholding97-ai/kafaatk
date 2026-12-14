@props(['activities'])

<div class="card ot-card h-calc">
    <h3 class="card-title d-flex align-items-center gap-10">
        <span>{{ _trans('common.Activity Feed') }}</span>
    </h3>

    <div class="appointment-schedule">
        <div class="timeline max-height-300 overflow-y-auto hide-scroll mt-0 p-0">
            @foreach ($activities as $activity)
                <div class="timeline-item">
                    <div class="time">
                        {{ formatTime($activity['time']) }}<br>
                        <span>{{ formatTime($activity['time']) }}</span>
                    </div>
                    <div class="circle"></div>
                    <div class="content">
                        <div class="user">
                            <img src="{{ $activity['user']->avatar }}" alt="trustedhrm" width="40">
                            <div>
                                <strong>{{ $activity['user']->name }}</strong><br />
                                <span>{{ $activity['user']->department->title ?? '' }}</span>
                            </div>
                        </div>
                        <div class="status {{ $activity['type'] == 'back' ? 'in' : $activity['type'] }}">
                            {{ ucfirst($activity['type']) }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
