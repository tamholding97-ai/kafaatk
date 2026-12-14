<div class="header-control-item">
    <div class="item-content">
        <div class="profile-navigate mt-0 cursor-pointer " id="profile_expand" data-bs-toggle="dropdown"
             role="navigation">
            <div class="profile-photo">
                <img src="{{ auth()->user()?->avatar }}" alt="profile">
            </div>
        </div>
        <div
            class="dropdown-menu dropdown-menu-end profile-expand-dropdown top-navbar-dropdown-menu ot-card pa-0 top-12"
            aria-labelledby="profile_expand">
            <div class="profile-expand-container">


                <div class="profile-expand-list d-flex flex-column align-items-center text-center">

                    <a href="{{route('user.profile')}}">
                        {{-- Profile --}}
                        <div class="profile-photo">
                            <img src="{{ auth()->user()?->avatar }}" alt="profile" width="50" height="50">
                        </div>
                        <h6 class="profile-info"> {{ auth()->user()?->name }}</h6>
                        <span class="text-12"> {{ auth()->user()?->email }}</span>
                    </a>

                    {{-- Buttons --}}
                    <div class="profile-buttons d-flex justify-content-between gap-10 mt-10 w-100">
                        <a class="profile-expand-item " href="{{ route('dashboard.logout') }}">
                            <div class="setting-icon icon icon-size-20 text-title d-flex align-items-center gap-10">
                                <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32"
                                     viewBox="0 0 24 24" fill="none">
                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                          stroke-miterlimit="10" stroke-width="1.5"
                                          d="M17.44 14.62L20 12.06 17.44 9.5M9.76 12.06h10.17M11.76 20c-4.42 0-8-3-8-8s3.58-8 8-8">
                                    </path>
                                </svg>
                                <span>{{ _trans('common.Logout') }}</span>
                            </div>
                        </a>
                        <span class="divider"></span>
                        <a class="profile-expand-item " href="{{ route('user.profile', ['settings']) }}">
                            <div class="setting-icon icon icon-size-20 text-title d-flex align-items-center gap-10">
                                <x-common.icons name="profile-edit" class="text-subtitle" size="20"
                                                stroke-width="1.5"/>
                                <span>{{ _trans('common.Profile') }}</span>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
