<!-- Plugins -->
<script src="{{ asset('assets/plugins/jquery/jquery-3.7.1.min.js') }}"></script>
<script src="{{ asset('assets/plugins/bootstrap/js/popper.min.js') }}"></script>
<script src="{{ asset('assets/plugins/bootstrap/js/bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/plugins/metis-menu/js/metis-menu.min.js') }}"></script>
<script src="{{ asset('assets/plugins/daterangepicker/js/moment.min.js') }}"></script>
<script src="{{ asset('assets/plugins/daterangepicker/js/daterangepicker.min.js') }}"></script>
<script src="{{ asset('assets/plugins/sweet-alert/js/sweetalert2@11.min.js') }}"></script>
<script src="{{ asset('assets/plugins/select2/js/select2.min.js') }}"></script>
<script src="{{ asset('assets/plugins/vanila-datepicker/datepicker.min.js') }}"></script>
<script src="{{ asset('assets/plugins/time-picker/jquery.timepicker.min.js') }}"></script>
<script src="{{ asset('assets/plugins/nprogress/nprogres.js') }}"></script>
<script src='{{ asset('assets/js/jquery-ui.js') }}'></script>
<script src="{{ asset('assets/js/bulk_action.js') }}"></script>
{{-- Editor --}}
<script src="{{ asset('assets/plugins/quilleditor/quill.min.js') }}"></script>

{{-- Laravel Echo & Pusher for real-time notifications and broadcasting --}}
@if ((isModuleActive('Notification') || isModuleActive('BulkImport')) && config('broadcasting.default') === 'pusher')
    <script src="{{ asset('assets/plugins/pusher/pusher.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.15.0/dist/echo.iife.js"></script>
    <script>
        (function() {
            @php
                $pusherKey = globalSetting('pusher_app_key', 'integration') ?: env('PUSHER_APP_KEY');
                $pusherSecret = globalSetting('pusher_app_secret', 'integration') ?: env('PUSHER_APP_SECRET');
                $pusherAppId = globalSetting('pusher_app_id', 'integration') ?: env('PUSHER_APP_ID');
                $pusherCluster = globalSetting('pusher_app_cluster', 'integration') ?: env('PUSHER_APP_CLUSTER');
                $broadcastDriver = config('broadcasting.default');
            @endphp

            if (typeof Pusher !== 'undefined') {
                window.Pusher = Pusher;

                const pusherKey = @json($pusherKey);
                const pusherCluster = @json($pusherCluster);
                const pusherEncrypted = true;

                if (pusherKey && pusherCluster) {
                    window.Echo = new Echo({
                        broadcaster: 'pusher',
                        key: pusherKey,
                        cluster: pusherCluster,
                        encrypted: pusherEncrypted,
                        forceTLS: pusherEncrypted,
                        disableStats: true,
                        auth: {
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                    'content')
                            }
                        }
                    });
                } else {
                    console.warn('⚠️ Pusher configuration is incomplete. Real-time notifications will not work.');
                }
            } else {
                console.warn('⚠️ Pusher library not loaded. Real-time notifications will not work.');
            }
        })();
    </script>
@endif

<script src="{{ asset('assets/js/main.js') }}"></script>

<script src="{{ asset('assets/js/backend_common.js') }}"></script>
<script src="{{ asset('assets/plugins/webticker/jquery.webticker2.js') }}?time={{ date('Ymdhis') }}"></script>


@include('layouts.inc.global-script')

@if (isModuleActive('Notification'))
    @include('notification::script')
@endif

@if (isModuleActive('EmployeeRewards') && !config('app.debug'))
    @include('employeerewards::award.modal')
@endif
