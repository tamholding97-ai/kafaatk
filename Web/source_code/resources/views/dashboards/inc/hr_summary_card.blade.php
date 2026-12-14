<div class="ot-card h-calc">
    <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20">
        <div class="dashboard-heading-wrapper d-flex gap-10">
            <img src="{{ auth()->user()->avatar }}" alt="trustedhrm"
                class="w-80 h-80 rounded-circle object-fit-cover bg-primary">
            <div class="dashboard-heading">
                <h3 class="title fw-semi-bold mb-0"> {{ _trans('common.Welcome') }} </h3>
                <span class="user-title text-primary text-26 fw-light">{{ auth()->user()->name }}</span>
                <p class="paragraph">{{ auth()->user()->role?->name }}</p>
            </div>
        </div>
        <span class="line-style"></span>
        <div class="user-related-info-item d-flex align-items-center gap-10">
            <div class="contents">
                <p class="paragraph text-16 mb-6 text-title text-capitalize fw-semibold">
                    {{ _trans('common.total employees') }}</p>
                <h6 class="title text-success text-18 fw-bold mb-8"> {{ $totalEmployee }}</h6>
                <p class="paragraph text-12 text-subtitle text-capitalize  mb-0 ">
                    {{ calculatePercentage($totalEmployee, $totalEmployee) }}%
                    {{ _trans('common.of total Employees') }}
                </p>
            </div>
        </div>

        <span class="line-style"></span>
        <div class="user-related-info-item d-flex align-items-center gap-10">
            <div class="contents">
                <p class="paragraph text-16 mb-6 text-title text-capitalize fw-semibold">
                    {{ _trans('common.today’s present') }}
                </p>
                <h6 class="title text-primary text-18 fw-bold mb-8">{{ $presentCount }}</h6>
                <p class="paragraph text-12 text-subtitle text-capitalize  mb-0 ">
                    {{ calculatePercentage($presentCount, $totalEmployee) }}%
                    {{ _trans('common.of total Employees') }}
                </p>
            </div>
        </div>

        <span class="line-style d-none d-xl-block "></span>
        <div class="user-related-info-item d-flex align-items-center gap-10 d-none d-xl-block">
            <div class="contents">
                <p class="paragraph text-16 mb-6 text-title text-capitalize fw-semibold">
                    {{ _trans('common.today’s absentees') }}
                </p>
                <h6 class="title text-danger text-18 fw-bold mb-8">{{ $absentCount }}</h6>
                <p class="paragraph text-12 text-subtitle text-capitalize  mb-0 ">
                    {{ calculatePercentage($absentCount, $totalEmployee) }}%
                    {{ _trans('common.of total Employees') }}
                </p>
            </div>
        </div>

        <span class="line-style d-none d-xxl-block d-xxxl-none"></span>
        <div class="user-related-info-item d-flex align-items-center gap-10 d-none d-xxl-block">
            <div class="contents">
                <p class="paragraph text-16 mb-6 text-title text-capitalize fw-semibold">
                    {{ _trans('common.Break') }}
                </p>
                <h6 class="title text-warning text-18 fw-bold mb-8">{{ $breakCount }}</h6>
                <p class="paragraph text-12 text-subtitle text-capitalize  mb-0 ">
                    {{ calculatePercentage($breakCount, $totalEmployee) }}%
                    {{ _trans('common.of total Employees') }}
                </p>
            </div>
        </div>

        <span class="line-style d-none d-xxxl-block"></span>
        <div class="user-related-info-item d-flex align-items-center gap-10 d-none d-xxxl-block">
            <div class="contents">
                <p class="paragraph text-16 mb-6 text-title text-capitalize fw-semibold">
                    {{ _trans('common.on leave') }}
                </p>
                <h6 class="title text-d text-18 fw-bold mb-8">{{ $leaveCount }}</h6>
                <p class="paragraph text-12 text-subtitle text-capitalize  mb-0 ">
                    {{ calculatePercentage($leaveCount, $totalEmployee) }}%
                    {{ _trans('common.of total Employees') }}
                </p>
            </div>
        </div>
    </div>
</div>
