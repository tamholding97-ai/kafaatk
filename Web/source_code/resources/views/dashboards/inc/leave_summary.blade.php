<div class="total-leave ot-card off-filter-drop-shadow border h-calc">
    <h3 class="card-title d-flex align-items-center gap-10">
        <span>{{ _trans('common.Leave Summary') }}</span>
    </h3>

    <div
        class="user-related-info d-flex flex-column justify-content-between gap-10 max-height-300 overflow-y-auto hide-scroll">

        <div class="user-related-info-item p-12 border radius-4 border-style-dashed">
            <div class="contents bg-white d-flex align-items-center gap-10">
                <span class="dot-style bg-green"></span>
                <h6 class="title fw-semibold mb-0">{{ $leaveSummary->sum('assigns_days') }}</h6>
                <p class="paragraph mb-0 text-subtitle fw-semibold text-14">{{ _trans('common.Annual Leave') }}
                </p>
            </div>
        </div>
        <div class="user-related-info-item p-12 border radius-4 border-style-dashed">
            <div class="contents bg-white d-flex align-items-center gap-10">
                <span class="dot-style bg-pink"></span>
                <h6 class="title fw-semibold mb-0">{{ $leaveSummary->sum('approved_days') }}</h6>
                <p class="paragraph mb-0 text-subtitle fw-semibold text-14">{{ _trans('common.Total Taken') }}
                </p>
            </div>
        </div>
        <div class="user-related-info-item p-2 border radius-4 border-style-dashed">
            <div class="contents bg-white d-flex align-items-center gap-10">
                <span class="dot-style bg-pink"></span>
                <h6 class="title fw-semibold mb-0">{{ $leaveSummary->sum('remaining_days') }}</h6>
                <p class="paragraph mb-0 text-subtitle fw-semibold text-14">
                    {{ _trans('common.Remaining Leave') }}
                </p>
            </div>
        </div>

        @foreach ($leaveSummary as $summary)
            <div class="user-related-info-item p-12 border radius-4 border-style-dashed">
                <div class="contents bg-white d-flex align-items-center gap-10">
                    <span class="dot-style bg-yellow"></span>
                    <h6 class="title fw-semibold mb-0">
                        {{ @$summary['remaining_days'] }}/{{ @$summary['assigns_days'] }}
                    </h6>
                    <p class="paragraph mb-0 text-subtitle fw-semibold text-14">{{ $summary['type'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</div>
