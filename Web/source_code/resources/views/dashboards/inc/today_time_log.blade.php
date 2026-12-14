<div class="col-lg-12">
    <h3 class="card-title d-flex align-items-center gap-10 mb-25">
        <span>{{ _trans('common.Today Time Log') }}</span>
    </h3>
    <div class="ot-card border off-filter-drop-shadow h-calc mb-24 radius-8 p-30 off-filter-drop-shadow">
        <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20">
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <h6 class="title text-16 fw-bold mb-8">
                        {{ timeInHourMinutes(@$todayAttendance->late_duration) }}</h6>
                    <p class="paragraph mb-0 text-subtitle fw-semibold">
                        {{ _trans('common.Late In Time') }}</p>
                </div>
            </div>
            <span class="line-style d-none d-sm-block"></span>
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <h6 class="title text-16 fw-bold mb-8">
                        {{ timeInHourMinutes(@$todayAttendance->early_exit_duration) }}
                    </h6>
                    <p class="paragraph mb-0 text-subtitle fw-semibold">
                        {{ _trans('common.Early in time') }}
                    </p>
                </div>
            </div>
            <span class="line-style d-none d-sm-block"></span>
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <h6 class="title text-16 fw-bold mb-8">
                        {{ timeInHourMinutes(@$todayAttendance->break_time) }}
                    </h6>
                    <p class="paragraph mb-0 text-subtitle fw-semibold">
                        {{ _trans('common.Break Time') }}</p>
                </div>
            </div>
            <span class="line-style d-none d-sm-block"></span>
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <h6 class="title text-16 fw-bold mb-8">
                        {{ timeInHourMinutes(@$todayAttendance->worked_time) }}
                    </h6>
                    <p class="paragraph mb-0 text-subtitle fw-semibold">
                        {{ _trans('common.Total Working Time') }}</p>
                </div>
            </div>
            {{-- need a haper link profile time log --}}
            <a href="{{ route('user.profile', ['id' => request('id'), 'slug' => 'time-log']) }}"
                class="btn-approve-soft border-0 dashboard-btn-soft-success fw-semibold">{{ _trans('common.View Profile') }}</a>
        </div>
    </div>
</div>
