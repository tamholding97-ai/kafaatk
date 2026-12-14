<script>
    /*------------------------------------------------------------------
         Notification Listener
    --------------------------------------------------------------------*/
    let soundQueue = [];
    let audio = new Audio("{{ Module::asset('notification:notification_music.wav') }}");

    $(document).ready(function() {
        if (Notification.permission !== "granted") {
            Notification.requestPermission();
        }

        if (window.Echo) {
            {{-- private(), not channel(): the notification channel is now
                 authorized server-side (routes/channels.php) and tenant-scoped.
                 A public channel let any browser subscribe to another user's
                 notifications, and with one Pusher app across tenants,
                 'user.42' was the same channel in every company. --}}
            window.Echo.private('tenant.{{ tenant('id') }}.user.{{ auth()->id() }}')
                .listen('.notification.created', (data) => {
                    const newNotification = `
                    <a class="dropdown-item topbar-dropdown-item d-flex align-items-start"
                        href="/notification/seen/${data.id}">
                        <div class="d-flex flex-column">
                            <div class="d-flex gap-3 flex-row">
                                <div class="item-content">
                                    <h6 class="notification">
                                        ${data.message ?? 'No message'}
                                    </h6>
                                </div>
                            </div>
                            <div class="item-status">
                                <span class="time">{{ _trans('common.Just now') }}</span>
                                <span class="status-dot active"></span>
                            </div>
                        </div>
                    </a>
                `;

                    $('#unread-notification-list').prepend(newNotification);

                    const $badge = $('#unread-notification-count');
                    $badge.removeClass('d-none');
                    let unreadNotificationCurrent = Number($badge.text().trim());

                    if (isNaN(unreadNotificationCurrent)) {
                        unreadNotificationCurrent = 0;
                    }

                    $badge.text(unreadNotificationCurrent + 1);

                    if (Notification.permission === "granted") {
                        let notification = new Notification(data.title, {
                            body: data.message,
                            icon: "{{ @globalSetting('favicon', 'brand') }}", // optional
                        });

                        // 🔔 Play sound
                        playNotificationSound();

                        notification.onclick = function(event) {
                            event.preventDefault();
                            let redirectUrl = data.web_redirect_url
                            if (redirectUrl) {
                                window.open(redirectUrl, "_blank");
                            }
                        }
                    }
                });
        }
    });

    // Helper function to strip HTML tags from notification message
    function stripHtml(html) {
        if (!html) return '';
        const tmp = document.createElement('DIV');
        tmp.innerHTML = html;
        return tmp.textContent || tmp.innerText || '';
    }


    // Function to play sound safely
    function playNotificationSound() {
        audio.currentTime = 0;
        audio.play().catch(() => {
            soundQueue.push(1);
        });
    }
</script>
