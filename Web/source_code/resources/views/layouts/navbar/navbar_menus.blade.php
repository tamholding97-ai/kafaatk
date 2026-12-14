<header class="header">
    @include('layouts.navbar.inc.navbar_left')
    
    <div class="header-controls">
        @include('layouts.navbar.inc.check_in_out')

        <x-navbar.language-dropdown />

        @include('layouts.navbar.inc.create_button')

        @include('layouts.navbar.inc.other')

        @if (isModuleActive('Notification'))
            @include('notification::notification-menu')
        @endif

        @include('layouts.navbar.inc.user_profile')
    </div>
</header>

<input type="hidden" id="selfie_based_attendance" value="{{ isEnabledSelfieBaseAttendance() }}">

@include('layouts.navbar.inc.mobile-navbar')
