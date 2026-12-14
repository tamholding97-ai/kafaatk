<div class="ot-card h-calc">
    <h3 class="card-title d-flex align-items-center gap-10 mb-25">
        <div class="icon icon-size-22 text-primary line-height-1">
            <x-common.icons name="bank" class="text-primary" size="20" stroke-width="1.5" />
        </div>
        <span>{{ _trans('common.Company info') }}</span>
    </h3>
    <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20">

        <div class="user-related-info-item d-flex align-items-center gap-10">
            <div class="contents">
                <h6 class="title fw-bold mb-6 text-18">{{ sprintf('%02d', @$totalEmployee) }}</h6>
                <p class="paragraph text-14 mb-0 text-subtitle fw-semibold text-capitalize">
                    {{ _trans('common.Employees') }}</p>
            </div>
        </div>
        <span class="line-style"></span>
        <div class="user-related-info-item d-flex align-items-center gap-10">
            <div class="contents">
                <h6 class="title fw-bold mb-6 text-18">{{ sprintf('%02d', @$totalDepartment) }}</h6>
                <p class="paragraph text-14 mb-0 text-subtitle fw-semibold text-capitalize">
                    {{ _trans('common.Departments') }}</p>
            </div>
        </div>
        <span class="line-style"></span>
        <div class="user-related-info-item d-flex align-items-center gap-10">
            <div class="contents">
                <h6 class="title fw-bold mb-6 text-18">{{ sprintf('%02d', @$totalBranch) }}</h6>
                <p class="paragraph text-14 mb-0 text-subtitle fw-semibold text-capitalize">
                    {{ _trans('common.Branches') }}</p>
            </div>
        </div>

    </div>
</div>
