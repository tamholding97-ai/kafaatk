@if ($integration->slug === 'google_calendar')
    <!-- Google Calendar Authorization Status -->
    <div class="alert alert-info mb-20" id="google-auth-status">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h6 class="mb-1">
                    <x-common.icons name="warning" size="16" class="text-info me-1" />
                    Authorization Status
                </h6>
                <p class="mb-0 text-14" id="auth-status-text">
                    Checking authorization status...
                </p>
            </div>
            <div id="auth-buttons" style="display: none;">
                <!-- Authorization buttons will be inserted here -->
            </div>
        </div>
    </div>
@endif

@push('script')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            @if ($integration->slug === 'google_calendar')
                checkGoogleAuthStatus();
            @endif
        });

        function checkGoogleAuthStatus() {
            fetch('{{ route('google.oauth.status') }}')
                .then(response => response.json())
                .then(data => {
                    const statusText = document.getElementById('auth-status-text');
                    const authButtons = document.getElementById('auth-buttons');

                    if (data.connected) {
                        statusText.innerHTML = `
                    <span class="text-success">✓ Connected</span> 
                    ${data.user_info ? 'as ' + data.user_info.email : ''}
                `;
                        authButtons.innerHTML = `
                    <form method="POST" action="${data.disconnect_url}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="me-1">
                                <path d="M12 22c5.5 0 10-4.5 10-10S17.5 2 12 2 2 6.5 2 12s4.5 10 10 10Z"></path>
                                <path d="m15 9-6 6M9 9l6 6"></path>
                            </svg>
                            Disconnect
                        </button>
                    </form>
                `;
                    } else {
                        statusText.innerHTML =
                            '<span class="text-warning">⚠ Not Connected - Save credentials and submit to connect</span>';
                        authButtons.innerHTML = ''; // No separate connect button - auto-connects on form submit
                    }

                    authButtons.style.display = 'block';
                })
                .catch(error => {
                    console.error('Error checking Google auth status:', error);
                    document.getElementById('auth-status-text').innerHTML =
                        '<span class="text-danger">Error checking status</span>';
                });
        }

        // Refresh status after form submission
        function refreshGoogleAuthStatus() {
            setTimeout(checkGoogleAuthStatus, 1000);
        }
    </script>
@endpush


{{-- App Credentials
Account ID
CdFRoebdT5SyfvIvjVplUA

Client ID
FKRldlTNTJqWQBsTPQK7Fg

Client Secret
3rx5XMe5vI42ub8CV95QRhNILT6c19gL

Token
Secret Token
Zoom sends the secret token in each event notification we send to your app.
Note: This secret token is used to verify event notifications sent by Zoom.
z5ECU3-vT6iy0yEIQDhWdQ --}}


{{-- App Credentials
Development
Use the credentials to access Zoom APIs from your app. Make sure to securely store the credentials. Do not store them in public repositories. Learn More
Client ID
cN9MnL0KS7COlXLD2W43Ig

Client Secret
jcL505O7Df2DgTxoICQ3Gx08I329gYSU

Secret Token
Zoom sends the secret token in each event notification we send to your app.
Note: This secret token is used to verify event notifications sent by Zoom.
Learn more
5SuqFmATRDqYv9tnhgIRaw
 --}}
