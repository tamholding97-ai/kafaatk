@if ($integration->slug === 'zoom')
    <!-- Zoom Authorization Status -->
    <div class="alert alert-info mb-20" id="zoom-auth-status">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h6 class="mb-1">
                    <x-common.icons name="warning" size="16" class="text-info me-1" />
                    Authorization Status
                </h6>
                <p class="mb-0 text-14" id="zoom-auth-status-text">
                    Checking authorization status...
                </p>
            </div>
            <div id="zoom-auth-buttons" style="display: none;">
                <!-- Authorization buttons will be inserted here -->
            </div>
        </div>
    </div>
@endif

@push('script')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            @if ($integration->slug === 'zoom')
                checkZoomAuthStatus();
            @endif
        });

        function checkZoomAuthStatus() {
            fetch('{{ route('zoom.oauth.status') }}', {
                    method: 'GET',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    const statusText = document.getElementById('zoom-auth-status-text');
                    const authButtons = document.getElementById('zoom-auth-buttons');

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
                    console.error('Error checking Zoom auth status:', error);
                    document.getElementById('zoom-auth-status-text').innerHTML =
                        '<span class="text-danger">Error checking status</span>';
                });
        }

        // Refresh status after form submission
        function refreshZoomAuthStatus() {
            setTimeout(checkZoomAuthStatus, 1000);
        }
    </script>
@endpush
