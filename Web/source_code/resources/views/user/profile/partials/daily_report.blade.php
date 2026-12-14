{{-- user info --}}
<h3 class="card-title  text-title border-bottom pb-20 ">{{ _trans('common.7 Days Time Log') }}</h3>
<div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20 mb-30">
    <div class="user-related-info-item d-flex align-items-center gap-10">
        <div class="contents">
            <p class="paragraph mb-6 text-title">{{ _trans('common.Total Working Hours') }}</p>
            <h6 class="title fw-semibold mb-0">{{ $time_log_reports['total_worked_time'] }} {{ _trans('common.Hours') }}</h6>
        </div>
    </div>
    <span class="line-style"></span>
    <div class="user-related-info-item d-flex align-items-center gap-10">
        <div class="contents">
            <p class="paragraph mb-6 text-title">{{ _trans('common.Total Breaking Hours') }}</p>
            <h6 class="title fw-semibold mb-0">{{ $time_log_reports['total_break_time'] }} {{ _trans('common.Hours') }}</h6>
        </div>
    </div>
    <span class="line-style"></span>
    <div class="user-related-info-item d-flex align-items-center gap-10">
        <div class="contents">
            <p class="paragraph mb-6 text-title">{{ _trans('common.Average Late In') }}</p>
            <h6 class="title fw-semibold mb-0">{{ $time_log_reports['average_late_time'] }} {{ _trans('common.Hours') }}</h6>
        </div>
    </div>
    <span class="line-style"></span>
    <div class="user-related-info-item d-flex align-items-center gap-10">
        <div class="contents">
            <p class="paragraph mb-6 text-title">{{ _trans('common.Late In') }}</p>
            <h6 class="title fw-semibold mb-0">{{ $time_log_reports['late_in_days'] }} {{ $time_log_reports['late_in_days'] > 1 ? 'Days' : 'Day' }}</h6>
        </div>
    </div>
    <span class="line-style"></span>
    <div class="user-related-info-item d-flex align-items-center gap-10">
        <div class="contents">
            <p class="paragraph mb-6 text-title">{{ _trans('common.Left Early') }}</p>
            <h6 class="title fw-semibold mb-0">{{ $time_log_reports['left_early_days'] }} {{ $time_log_reports['left_early_days'] > 1 ? 'Days' : 'Day' }}</h6>
        </div>
    </div>
    <span class="line-style"></span>
    <div class="user-related-info-item d-flex align-items-center gap-10">
        <div class="contents">
            <p class="paragraph mb-6 text-title">{{ _trans('common.Total Overtime') }}</p>
            <h6 class="title fw-semibold mb-0">{{ $time_log_reports['total_overtime'] }} {{ _trans('common.Hours') }}</h6>
        </div>
    </div>
</div>

<div class="wrapper max-height-500 overflow-y-auto">
    @foreach ($time_log_reports['time_logs'] ?? [] as $timeline)
        <div class="border p-3 mb-24 rounded-3 overflow-y-auto">
            <x-attendance-timeline-component :row="$timeline"/>
        </div>
    @endforeach
</div>
