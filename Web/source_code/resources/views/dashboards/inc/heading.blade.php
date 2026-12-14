<div class="ot-card h-calc">
    <div class="dashboard-heading-wrapper d-flex gap-10">
        <img src="{{ asset('assets/images/gallery/welcome_badge.gif') }}" alt="trustedhrm"
            class="welcome-icon d-none d-sm-block">
        <div class="dashboard-heading">
            <h3 class="title fw-semi-bold">
                {{ _trans('common.Welcome to') }}
                {{ @globalSetting('company_name', 'brand') }}
                <span class="user-title text-primary">{{ auth()->user()->name }}</span>
            </h3>
            <p class="paragraph">
                {{ _trans('common.Manage employee records, track performance and ensure compliance
                                effortlessly. Your hub for all HR needs.') }}
            </p>
        </div>
    </div>
</div>
