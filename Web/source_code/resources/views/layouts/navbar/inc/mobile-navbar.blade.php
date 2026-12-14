{{-- Mobile Menu Footer --}}
<div class="mobile-menu-footer d-nones">
    <div class="container-fluid-fluid p-0">
        <div class="row">
            <div class="col-lg-12">
                <div class="footer-mobile-wrapper">
                    <ul class="listing flex-fill">
                        <li class="single-list">
                            @php
                                // Determine the appropriate dashboard route based on current route and user role
                                $dashboardRoute = 'staff.dashboard'; // default

                                if (request()->routeIs('hr.dashboard') || request()->routeIs('hr.*')) {
                                    $dashboardRoute = 'hr.dashboard';
                                } elseif (request()->routeIs('staff.dashboard') || request()->routeIs('staff.*')) {
                                    $dashboardRoute = 'staff.dashboard';
                                } elseif (request()->routeIs('admin.dashboard') || request()->routeIs('admin.*')) {
                                    $dashboardRoute = 'admin.dashboard';
                                }

                                // Check if current route is any dashboard route for active state
                                $isDashboardActive =
                                    request()->routeIs('admin.dashboard') ||
                                    request()->routeIs('hr.dashboard') ||
                                    request()->routeIs('staff.dashboard');
                            @endphp
                            <a href="{{ route($dashboardRoute) }}"
                                class="home-btn {{ $isDashboardActive ? 'active' : '' }}">
                                <x-common.icons name="home3" class=" mb-0" size="20" stroke-width="1.5" />
                                <span class="title">{{ _trans('common.Home') }}</span>
                            </a>
                        </li>
                        <li class="single-list">
                            <a href="{{ route('leave.request.leaveLog') }}"
                                class="{{ request()->routeIs('leave.request.leaveLog') ? 'active' : '' }}">
                                <x-common.icons name="login" class=" mb-0" size="20" stroke-width="1.5" />
                                <span class="title">{{ _trans('common.Leave') }}</span>
                            </a>
                        </li>

                        @if (isModuleActive('Notification'))
                            <li class="single-list counter">
                                <a href="{{ route('notification.index') }}"
                                    class="{{ request()->routeIs('notification.*') ? 'active' : '' }}">
                                    <div class="position-relative">
                                        <x-common.icons name="notification" class=" mb-0" size="20"
                                            stroke-width="1.5" />
                                        <span class="count">0</span>
                                    </div>
                                    <span class="title">{{ _trans('common.Notify') }}</span>
                                </a>
                            </li>
                        @endif
                        <li class="single-list counter">
                            <a href="{{ route('notice.index') }}"
                                class="{{ request()->routeIs('notice.*') ? 'active' : '' }}">
                                <div class="position-relative">
                                    <x-common.icons name="chat" class=" mb-0" size="20" stroke-width="1.5" />
                                    <span class="count">0</span>
                                </div>
                                <span class="title">{{ _trans('common.Notice') }}</span>
                            </a>
                        </li>
                        <li class="single-list counter">
                            <a href="{{ route('user.profile') }}"
                                class="{{ request()->routeIs('user.profile') ? 'active' : '' }}">
                                <x-common.icons name="settings" class="mb-0" size="20" stroke-width="1.5" />
                                <span class="title">{{ _trans('common.Setting') }}</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
{{-- / Mobile Menu Footer --}}
