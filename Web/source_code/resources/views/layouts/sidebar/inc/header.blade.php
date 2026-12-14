{{-- Logo --}}
<div class="sidebar-logo">
    <a href="{{ route('staff.dashboard') }}" class="img-tag sidebar-logo">
        <img class="full-logo" src="{{ globalSetting('logo_white', 'brand') }}" alt="trustedhrm">
        <img class="half-logo" src="{{ @globalSetting('logo_white', 'brand') }}" alt="Icon" width="30" height="30">
    </a>
</div>
{{-- / Logo --}}

{{-- Arrow Toggle Buttons --}}
<div class="arrow-toggle-sidebar d-block d-lg-none">
    <button class="close-toggle sidebar-toggle">
        <x-common.icons name="closed-round" class="text-white" size="26" stroke-width="1.5"/>
    </button>
</div>
{{-- /Arrow Toggle Buttons --}}
