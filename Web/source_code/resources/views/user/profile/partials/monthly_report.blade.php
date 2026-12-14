<div class="wrapper">
    {{-- Month Summary Card Two --}}
    <div class="row g-y-16 mb-3">
        <div class="d-flex align-items-start justify-content-between gap-10 mb-0">
            <h5 class="card-title mb-0">Total Time Log</h5>
        </div>
        <div class="col-sm-6 col-xs-6 col-md-4 col-lg-4 col-xl-4 col-xxl-3">
            <div class="summery-card-two h-calc">
                <x-common.icons name="time" class="text-primary mb-6" size="24" stroke-width="1.5"/>
                <div class="card-heading">
                    <div class="card-content">
                        <span class="count">{{ formatToHoursMinutes($monthly_reports['total_worked_time']) }}</span>
                        <span class="text-subtitle text-14 text-capitalize pb-0">Total Working Hours</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xs-6 col-md-4 col-lg-4 col-xl-4 col-xxl-3">
            <div class="summery-card-two h-calc">
                <x-common.icons name="time" class="text-primary mb-6" size="24" stroke-width="1.5"/>
                <div class="card-heading">
                    <div class="card-content">
                        <span class="count">{{ formatToHoursMinutes($monthly_reports['total_break_time']) }} </span>
                        <span class="text-subtitle text-14 text-capitalize pb-0">Total Breaking Hours</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xs-6 col-md-4 col-lg-4 col-xl-4 col-xxl-3">
            <div class="summery-card-two h-calc">
                <x-common.icons name="chart-analytics" class="text-primary text-primary mb-6" size="24"
                                stroke-width="1.5"/>
                <div class="card-heading">
                    <div class="card-content">
                        <span class="count">{{ formatToHoursMinutes($monthly_reports['total_overtime']) }}</span>
                        <span class="text-subtitle text-14 text-capitalize pb-0">Total Overtime</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xs-6 col-md-4 col-lg-4 col-xl-4 col-xxl-3">
            <div class="summery-card-two h-calc">
                <x-common.icons name="calendar" class="text-primary text-primary mb-6" size="24"
                                stroke-width="1.5"/>
                <div class="card-heading">
                    <div class="card-content">
                        <span class="count">{{ $monthly_reports['late_in_days'] }} /<span
                                    class="text-subtitle text-20">{{ $monthly_reports['total_working_days'] }}</span> </span>
                        <span class="text-subtitle text-14 text-capitalize pb-0">Total Late In</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- / --}}


    {{-- Month Days Summary --}}
    <div class="month-time-log border p-3 mb-24 rounded-3">

        {{-- Time Log Summary --}}
        <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20 mb-30">

            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <p class="paragraph mb-6 text-title"><span class="doted bg-dark"></span> Total Working
                        Hours</p>
                    <h6 class="title fw-bold mb-0 text-24"> {{ formatToHoursMinutes($monthly_reports['total_stay_time']) }}</h6>
                </div>
            </div>
            <span class="line-style"></span>
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <p class="paragraph mb-6 text-title"><span class="doted bg-green"></span> Productive
                        Hours</p>
                    <h6 class="title fw-bold mb-0 text-24">{{ formatToHoursMinutes($monthly_reports['total_worked_time']) }}</h6>
                </div>
            </div>
            <span class="line-style"></span>
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <p class="paragraph mb-6 text-title"><span class="doted bg-yellow"></span> Break
                        Hours
                    </p>
                    <h6 class="title fw-bold mb-0 text-24">{{ formatToHoursMinutes($monthly_reports['total_break_time']) }}</h6>
                </div>
            </div>
            <span class="line-style"></span>
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <p class="paragraph mb-6 text-title"><span class="doted bg-blue"></span> Overtime</p>
                    <h6 class="title fw-bold mb-0 text-24">{{ formatToHoursMinutes($monthly_reports['total_overtime']) }}</h6>
                </div>
            </div>
        </div>
        {{-- /Time Log Summary --}}

        {{-- Time Log Timeline --}}
        <div class="monthly-attendance-summary overflow-y-auto">
            <div class="flex-fill overflow-y-auto">
                <div class="timeline w-auto p-0" style="width: 100%;">
                    <div class="block working" style="width: {{ $monthly_reports['worked_percent'] }}%;">
                        {{ formatToHoursMinutes($monthly_reports['total_worked_time']) }}
                    </div>
                    <div class="block break" style="width: {{ $monthly_reports['break_percent'] }}%;">
                        {{ formatToHoursMinutes($monthly_reports['total_break_time']) }}
                    </div>
                    <div class="block overtime" style="width: {{ $monthly_reports['overtime_percent'] }}%;">
                        {{ formatToHoursMinutes($monthly_reports['total_overtime']) }}
                    </div>
                </div>

                @php
                    $parts = explode(':', $monthly_reports['total_stay_time'] ?? '00:00:00');
                    $totalHours  = array_sum($parts);
                    $percentStart = 10;
                    $increse = 5;
                    if ($totalHours >= 100){
                        $percent = 100;
                        $increse = 50;
                    }
                @endphp
                <div class="time-labels">
                    @for ($percent = $percentStart; $percent <= $totalHours; $percent+=$increse)
                        <div class="d-flex flex-column align-items-center gap-6">
                            <span>|</span>
                            <span>{{ $percent }} Hrs</span>
                        </div>
                    @endfor
                </div>
            </div>
        </div>
    </div>
</div>
