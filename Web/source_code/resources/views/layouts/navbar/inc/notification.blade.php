<div class="header-control-item d-none d-lg-flex">
    <div class="item-content">
        <button class="mt-0 sm-btn-with-radius position-relative bg-transparent p-0" type="button"
            id="topbar-notifications" data-bs-toggle="dropdown" aria-expanded="false">
            <span>
                <x-common.icons name="notification6" class="text-subtitle" size="21" stroke-width="1.5" />
            </span>
            <span id="unread-notification"
                class="{{ isset($unreadNotifications) && count($unreadNotifications) ? '' : 'd-none' }} notification-badge">
                {{ isset($unreadNotifications) ? count($unreadNotifications) : 0 }}
            </span>
        </button>

        <div class="dropdown-menu dropdown-menu-end topbar-dropdown-menu ot-card pv-32 ph-16 topbar-notifications"
            aria-labelledby="topbar-notifications">
            <div class="topbar-dropdown-header">
                <h6>{{ _trans('common.Notifications') }}</h6>
            </div>

            <div class="topbar-dropdown-content min-height-200  max-height-300 overflow-y-auto hide-scroll"
                id="unread-notification-list">
                @forelse ($unreadNotifications ?? [] as $key => $notification)
                    <a class="dropdown-item topbar-dropdown-item d-flex align-items-start"
                        href="{{ $notification->web_redirect_url ?? route('readNotification', $notification->id) }}">
                        <div class="d-flex flex-column">
                            <div class="d-flex gap-3 flex-row">
                                <div class="item-content">
                                    <h6 class="notification">
                                        {!! @$notification->message !!}</p>
                                    </h6>
                                </div>
                            </div>
                            <div class="item-status">
                                <span class="time"> {{ @$notification->created_at->diffForHumans() }}
                                </span>
                                <span class="status-dot active"></span>
                            </div>
                        </div>
                    </a>
                @empty
                    <p class="text-center text-14 mt-60 mb-0">{{ _trans('common.No Notification Found') }}
                    </p>
                @endforelse
            </div>
            <div class="d-flex align-items-center">
                <a class="topbar-dropdown-footer ot-btn-primary w-100 text-decoration-none"
                    href="{{ route('notification.index') }}">{{ _trans('common.See All Notifications') }}
                </a>
            </div>
        </div>
    </div>
</div>
