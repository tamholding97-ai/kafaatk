<div class="ot-card h-calc">
    <h3 class="card-title d-flex align-items-center gap-10 mb-25">
        <div class="icon icon-size-22 text-primary line-height-1">
            <x-common.icons name="time" class="text-primary" size="20" stroke-width="1.5" />
        </div>
        <span>{{ _trans('common.This Month') }}</span>
    </h3>
    <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20">

        <div class="user-related-info-item d-flex align-items-center gap-10">
            <div class="contents">
                <h6 class="title fw-bold mb-6 text-18">{{ sprintf('%02d', @$totalSupportTicket) }}</h6>
                <p class="paragraph text-14 mb-0 text-subtitle fw-semibold text-capitalize">
                    {{ _trans('common.support ticket') }}</p>
            </div>
        </div>
        <span class="line-style"></span>
        <div class="user-related-info-item d-flex align-items-center gap-10">
            <div class="contents">
                <h6 class="title fw-bold mb-6 text-18">{{ sprintf('%02d', @$totalClaim) }}</h6>
                <p class="paragraph text-14 mb-0 text-subtitle fw-semibold text-capitalize">
                    {{ _trans('common.claims') }}</p>
            </div>
        </div>
        <span class="line-style"></span>
        <div class="user-related-info-item d-flex align-items-center gap-10">
            <div class="contents">
                <h6 class="title fw-bold mb-6 text-18">{{ sprintf('%02d', @$totalLeaveRequest) }}</h6>
                <p class="paragraph text-14 mb-0 text-subtitle fw-semibold text-capitalize">
                    {{ _trans('common.leave request') }}</p>
            </div>
        </div>
    </div>
</div>
