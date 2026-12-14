<div class="ot-card h-calc">
    <h3 class="card-title d-flex align-items-center gap-10 mb-25">
        <div class="icon icon-size-22 text-primary line-height-1">
            <x-common.icons name="list_layout" class="text-primary" size="20" stroke-width="1.5" />
        </div>
        <span>{{ _trans('common.Summary') }}</span>
    </h3>
    <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20 mb-3">

        <div class="user-related-info-item d-flex align-items-center gap-10">
            <div class="contents">
                <h6 class="title fw-bold mb-6 text-18">{{ sprintf('%02d', @$totalShift) }}</h6>
                <p class="paragraph text-14 mb-0 text-subtitle fw-semibold text-capitalize">
                    {{ _trans('common.Total Shift') }}</p>
            </div>
        </div>
        <span class="line-style"></span>
        <div class="user-related-info-item d-flex align-items-center gap-10">
            <div class="contents">
                <h6 class="title fw-bold mb-6 text-18">{{ sprintf('%02d', @$totalFemaleEmployee) }}</h6>
                <p class="paragraph text-14 mb-0 text-subtitle fw-semibold text-capitalize">
                    {{ _trans('common.female employee') }}</p>
            </div>
        </div>
        <span class="line-style"></span>
        <div class="user-related-info-item d-flex align-items-center gap-10">
            <div class="contents">
                <h6 class="title fw-bold mb-6 text-18">{{ sprintf('%02d', @$totalMaleEmployee) }}</h6>
                <p class="paragraph text-14 mb-0 text-subtitle fw-semibold text-capitalize">
                    {{ _trans('common.male employee') }}</p>
            </div>
        </div>
        <span class="line-style"></span>
        <div class="user-related-info-item d-flex align-items-center gap-10">
            <div class="contents">
                <h6 class="title fw-bold mb-6 text-18">{{ sprintf('%02d', @$totalMarriedEmployee) }}</h6>
                <p class="paragraph text-14 mb-0 text-subtitle fw-semibold text-capitalize">
                    {{ _trans('common.married employee') }}</p>
            </div>
        </div>
        <span class="line-style d-none d-lg-block"></span>
        <div class="user-related-info-item d-flex align-items-center gap-10 d-none d-lg-block">
            <div class="contents">
                <h6 class="title fw-bold mb-6 text-18">{{ sprintf('%02d', @$totalUnMarriedEmployee) }}</h6>
                <p class="paragraph text-14 mb-0 text-subtitle fw-semibold text-capitalize">
                    {{ _trans('common.unmarried employee') }}</p>
            </div>
        </div>
        <span class="line-style"></span>
        <div class="user-related-info-item d-flex align-items-center gap-10">
            <div class="contents">
                <h6 class="title fw-bold mb-6 text-18">{{ sprintf('%02d', @$totalBloodGroup) }}</h6>
                <p class="paragraph text-14 mb-0 text-subtitle fw-semibold text-capitalize">
                    {{ _trans('common.blood group') }}</p>
            </div>
        </div>
    </div>
</div>
