<div class="col-lg-12">
    <h3 class="card-title d-flex align-items-center gap-10 mb-25">
        <span>{{ _trans('common.Current Month') }}</span>
    </h3>
    <div class="ot-card h-calc radius-8 p-30 border off-filter-drop-shadow">
        <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20 mb-22">
            {{-- When Single Shift, Show this card --}}
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <div class="contents">
                        <h6 class="title text-16 fw-bold mb-8">
                            {{ $monthlyAttendanceSummary->total_attendance }} {{ _trans('common.Days') }}
                        </h6>
                        <p class="paragraph mb-0 text-subtitle fw-semibold">
                            {{ _trans('common.Working') }}
                        </p>
                    </div>
                </div>
            </div>

            <span class="line-style d-none d-sm-block"></span>
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <h6 class="title text-16 fw-bold mb-8">
                        {{ timeInHourMinutes($monthlyAttendanceSummary->total_worked_time) }}
                    </h6>
                    <p class="paragraph mb-0 text-subtitle fw-semibold">
                        {{ _trans('common.Worked Time') }}
                    </p>
                </div>
            </div>

            <span class="line-style d-none d-sm-block"></span>
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <h6 class="title text-16 fw-bold mb-8">
                        {{ timeInHourMinutes(@$monthlyAttendanceSummary->total_over_time) }}
                    </h6>
                    <p class="paragraph mb-0 text-subtitle fw-semibold">
                        {{ _trans('common.Over Time') }}
                    </p>
                </div>
            </div>
            <span class="line-style d-none d-sm-block"></span>
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <h6 class="title text-16 fw-bold mb-8">
                        {{ timeInHourMinutes(@$monthlyAttendanceSummary->total_break_time) }}
                    </h6>
                    <p class="paragraph mb-0 text-subtitle fw-semibold">
                        {{ _trans('common.Break Time') }}
                    </p>
                </div>
            </div>

            <span class="line-style d-none d-sm-block"></span>
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <h6 class="title text-16 fw-bold mb-8">{{ @$currentMonthLeave }} - {{ _trans('common.Days') }}
                    </h6>
                    <p class="paragraph mb-0 text-subtitle fw-semibold">
                        {{ _trans('common.Total Leaves') }}
                    </p>
                </div>
            </div>
            <a href="{{ route('user.profile', ['id' => request('id'), 'slug' => 'monthly-report']) }}"
                class="btn-regular-soft border-0 dashboard-btn-soft-primary fw-semibold">{{ _trans('common.View Report') }}</a>
        </div>
        <div class="d-flex align-items-center gap-8 d-none d-sm-flex">
            <x-common.icons name="warning" class="text-subtitle" size="16" stroke-width="1.5" />
            <p class="text-subtitle text-capitalize text-14 mb-0 line-height-1">
                {{ _trans('common.Monthly working report summary') }}
            </p>
        </div>
    </div>
</div>
