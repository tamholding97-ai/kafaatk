{{-- Start Check In Buttons --}}
@if (!attendanceStatus('check_in'))
    <div class="form-group button-hold-container mb-10">
        <button class="button-hold check-in-out-button-hold" id="check-in-out-button-hold" data-bs-toggle="tooltip"
            data-bs-placement="top" title="{{ _trans('common.Press and Hold') }}">
            <div>
                <div class="icon-text">
                    <div class="icon text-white">
                        @include('attendance.finger-icon')
                    </div>
                    <span class="text-14 fw-semibold text-white">
                        {{ _trans('common.Check In') }}
                    </span>
                </div>
                <svg class="progress" viewBox="0 0 32 32">
                    <circle r="8" cx="16" cy="16" stroke="transparent" />
                </svg>
                <svg class="tick" viewBox="0 0 32 32">
                    <polyline points="18,7 11,16 6,12" />
                </svg>
            </div>
        </button>


        {{-- /Message how to hold now --}}
        <input type="hidden" id="checkInOrCheckOutUrl" value="{{ route('attendance.checkin') }}">
    </div>

    {{-- Processing Overlay --}}
    <div id="processing-overlay" class="processing-overlay" style="display: none;">
        <div class="processing-content">
            <div class="d-flex align-items-center justify-content-center gap-6">
                <div class="spinner-border spinner-border-sm text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="text-14 fw-semibold text-primary m-0">
                    {{ _trans('common.Processing...') }}
                </p>
            </div>
        </div>
    </div>

    {{-- Processing Overlay modal --}}
    <div id="processing-overlay-modal" class="processing-overlay-modal" style="display: none;">
        <div class="processing-content">
            <div class="d-flex align-items-center justify-content-center gap-6">
                <div class="spinner-border spinner-border-sm text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="text-14 fw-semibold text-primary m-0">
                    {{ _trans('common.Processing...') }}
                </p>
            </div>
        </div>
    </div>

    {{-- Message how to hold now --}}
    <div class="div text-center d-flex align-items-center justify-content-center gap-6 mt-20">
        <div class="icon icon-size-20 text-subtitle">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                <path
                    d="M18.3262 9.89062C18.0519 9.89062 17.7897 9.94327 17.549 10.0389C17.3048 9.14414 16.4848 8.48438 15.5137 8.48438C14.9739 8.48438 14.4809 8.68814 14.1074 9.02278C13.734 8.68814 13.2409 8.48438 12.7012 8.48438C12.4548 8.48438 12.218 8.52684 11.9981 8.60484V6.32812C11.9981 5.16502 11.0518 4.21875 9.88868 4.21875C8.72557 4.21875 7.77931 5.16502 7.77931 6.32812V12.5327C7.43989 12.1933 7.16136 11.9148 7.16136 11.9148C6.38159 11.135 5.1192 11.0904 4.28904 11.8118C3.45481 12.5327 3.32028 13.7891 3.98276 14.6722C3.99026 14.6822 3.99804 14.692 4.00611 14.7015L7.13347 18.4366C7.47307 18.8422 7.96311 19.0935 8.39543 19.3152C8.71006 19.4766 9.18556 19.7205 9.18556 19.8752V21.8906C9.18556 23.0537 10.1318 24 11.2949 24H16.9199C18.083 24 19.0293 23.0537 19.0293 21.8906V20.4375C19.0293 20.1593 19.2964 19.8242 19.5792 19.4695C19.9805 18.9659 20.4356 18.395 20.4356 17.625V12C20.4356 10.8369 19.4893 9.89062 18.3262 9.89062ZM18.4795 18.593C18.0781 19.0966 17.6231 19.6675 17.6231 20.4375V21.8906C17.6231 22.2783 17.3076 22.5938 16.9199 22.5938H11.2949C10.9072 22.5938 10.5918 22.2783 10.5918 21.8906V19.8751C10.5918 18.8612 9.69326 18.4004 9.03711 18.0638C8.70828 17.8952 8.36829 17.7209 8.21164 17.5337L5.09843 13.8156C4.88811 13.522 4.93503 13.1121 5.20995 12.8745C5.48665 12.634 5.90707 12.6492 6.167 12.9091C6.167 12.9091 7.87062 14.6128 7.98565 14.7276C8.42675 15.1679 9.18551 14.8557 9.18551 14.23V6.32812C9.18551 5.94042 9.50093 5.625 9.88864 5.625C10.2763 5.625 10.5918 5.94042 10.5918 6.32812V12C10.5918 12.3883 10.9066 12.7031 11.2949 12.7031C11.6832 12.7031 11.998 12.3883 11.998 12V10.5938C11.998 10.206 12.3134 9.89062 12.7011 9.89062C13.0888 9.89062 13.4043 10.206 13.4043 10.5938V12C13.4043 12.3883 13.7191 12.7031 14.1074 12.7031C14.4957 12.7031 14.8105 12.3883 14.8105 12V10.5938C14.8105 10.206 15.1259 9.89062 15.5136 9.89062C15.9013 9.89062 16.2168 10.206 16.2168 10.5938V12C16.2168 12.3883 16.5316 12.7031 16.9199 12.7031C17.3082 12.7031 17.623 12.3883 17.623 12C17.623 11.6123 17.9384 11.2969 18.3261 11.2969C18.7138 11.2969 19.0293 11.6123 19.0293 12V17.625H19.0293C19.0293 17.9032 18.7622 18.2383 18.4795 18.593Z"
                    fill="currentColor" />
                <path
                    d="M9.89062 0C9.50231 0 9.1875 0.314812 9.1875 0.703125V2.10938C9.1875 2.49769 9.50231 2.8125 9.89062 2.8125C10.2789 2.8125 10.5938 2.49769 10.5938 2.10938V0.703125C10.5938 0.314812 10.2789 0 9.89062 0Z"
                    fill="currentColor" />
                <path
                    d="M13.6946 1.1122C13.4201 0.837602 12.9749 0.837602 12.7003 1.1122L11.7059 2.10655C11.4314 2.38115 11.4314 2.82632 11.7059 3.10091C11.9804 3.37551 12.4257 3.37551 12.7003 3.10091L13.6946 2.10655C13.9692 1.83196 13.9692 1.38679 13.6946 1.1122Z"
                    fill="currentColor" />
                <path
                    d="M8.06966 2.10655L7.0753 1.1122C6.80076 0.837602 6.35554 0.837602 6.08095 1.1122C5.80635 1.38679 5.80635 1.83196 6.08095 2.10655L7.0753 3.10091C7.34985 3.37551 7.79512 3.37551 8.06966 3.10091C8.34426 2.82632 8.34426 2.38115 8.06966 2.10655Z"
                    fill="currentColor" />
                <path
                    d="M14.8125 4.21875H13.4062C13.0179 4.21875 12.7031 4.53356 12.7031 4.92188C12.7031 5.31019 13.0179 5.625 13.4062 5.625H14.8125C15.2008 5.625 15.5156 5.31019 15.5156 4.92188C15.5156 4.53356 15.2008 4.21875 14.8125 4.21875Z"
                    fill="currentColor" />
                <path
                    d="M6.375 4.21875H4.96875C4.58044 4.21875 4.26562 4.53356 4.26562 4.92188C4.26562 5.31019 4.58044 5.625 4.96875 5.625H6.375C6.76331 5.625 7.07813 5.31019 7.07813 4.92188C7.07813 4.53356 6.76331 4.21875 6.375 4.21875Z"
                    fill="currentColor" />
            </svg>
        </div>
        <p class="text-14 text-capitalizes fw-semibold text-subtitle m-0 pb-0">
            {{ _trans('common.Press and hold to check in') }}
        </p>
    </div>
    {{-- /Message how to hold now --}}

    <x-attendance-alert type="checkin" :modal="@$modal" />
@endif
{{-- End Check In Buttons --}}

{{-- Start Check Out Buttons --}}
@if (attendanceStatus('check_in') && !attendanceStatus('check_out'))
    <div class="form-group button-hold-container check-out-bg-color mb-10">
        <button class="button-hold check-in-out-button-hold" id="check-in-out-button-hold" data-bs-toggle="tooltip"
            data-bs-placement="top" title="{{ _trans('common.Hold to check out') }}">
            <div>
                <div class="icon-text">
                    <div class="icon text-white">
                        @include('attendance.finger-icon')
                    </div>
                    <span class="text-14 fw-semibold text-white">{{ _trans('common.Check Out') }}</span>
                </div>
                <svg class="progress" viewBox="0 0 32 32">
                    <circle r="8" cx="16" cy="16" stroke="transparent" />
                </svg>
                <svg class="tick" viewBox="0 0 32 32">
                    <polyline points="18,7 11,16 6,12" />
                </svg>
            </div>
        </button>
        <input type="hidden" id="checkInOrCheckOutUrl" value="{{ route('attendance.checkout') }}">
    </div>

    {{-- Processing Overlay --}}
    <div id="processing-overlay" class="processing-overlay" style="display: none;">
        <div class="processing-content">
            <div class="d-flex align-items-center justify-content-center gap-6">
                <div class="spinner-border spinner-border-sm text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="text-14 fw-semibold text-primary m-0">
                    {{ _trans('common.Processing...') }}
                </p>
            </div>
        </div>
    </div>

    {{-- Processing Overlay modal --}}
    <div id="processing-overlay-modal" class="processing-overlay-modal" style="display: none;">
        <div class="processing-content">
            <div class="d-flex align-items-center justify-content-center gap-6">
                <div class="spinner-border spinner-border-sm text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="text-14 fw-semibold text-primary m-0">
                    {{ _trans('common.Processing...') }}
                </p>
            </div>
        </div>
    </div>

    {{-- Message how to hold now --}}
    <div class="div text-center d-flex align-items-center justify-content-center gap-6 mt-20">
        <div class="icon icon-size-20 text-subtitle">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                <path
                    d="M18.3262 9.89062C18.0519 9.89062 17.7897 9.94327 17.549 10.0389C17.3048 9.14414 16.4848 8.48438 15.5137 8.48438C14.9739 8.48438 14.4809 8.68814 14.1074 9.02278C13.734 8.68814 13.2409 8.48438 12.7012 8.48438C12.4548 8.48438 12.218 8.52684 11.9981 8.60484V6.32812C11.9981 5.16502 11.0518 4.21875 9.88868 4.21875C8.72557 4.21875 7.77931 5.16502 7.77931 6.32812V12.5327C7.43989 12.1933 7.16136 11.9148 7.16136 11.9148C6.38159 11.135 5.1192 11.0904 4.28904 11.8118C3.45481 12.5327 3.32028 13.7891 3.98276 14.6722C3.99026 14.6822 3.99804 14.692 4.00611 14.7015L7.13347 18.4366C7.47307 18.8422 7.96311 19.0935 8.39543 19.3152C8.71006 19.4766 9.18556 19.7205 9.18556 19.8752V21.8906C9.18556 23.0537 10.1318 24 11.2949 24H16.9199C18.083 24 19.0293 23.0537 19.0293 21.8906V20.4375C19.0293 20.1593 19.2964 19.8242 19.5792 19.4695C19.9805 18.9659 20.4356 18.395 20.4356 17.625V12C20.4356 10.8369 19.4893 9.89062 18.3262 9.89062ZM18.4795 18.593C18.0781 19.0966 17.6231 19.6675 17.6231 20.4375V21.8906C17.6231 22.2783 17.3076 22.5938 16.9199 22.5938H11.2949C10.9072 22.5938 10.5918 22.2783 10.5918 21.8906V19.8751C10.5918 18.8612 9.69326 18.4004 9.03711 18.0638C8.70828 17.8952 8.36829 17.7209 8.21164 17.5337L5.09843 13.8156C4.88811 13.522 4.93503 13.1121 5.20995 12.8745C5.48665 12.634 5.90707 12.6492 6.167 12.9091C6.167 12.9091 7.87062 14.6128 7.98565 14.7276C8.42675 15.1679 9.18551 14.8557 9.18551 14.23V6.32812C9.18551 5.94042 9.50093 5.625 9.88864 5.625C10.2763 5.625 10.5918 5.94042 10.5918 6.32812V12C10.5918 12.3883 10.9066 12.7031 11.2949 12.7031C11.6832 12.7031 11.998 12.3883 11.998 12V10.5938C11.998 10.206 12.3134 9.89062 12.7011 9.89062C13.0888 9.89062 13.4043 10.206 13.4043 10.5938V12C13.4043 12.3883 13.7191 12.7031 14.1074 12.7031C14.4957 12.7031 14.8105 12.3883 14.8105 12V10.5938C14.8105 10.206 15.1259 9.89062 15.5136 9.89062C15.9013 9.89062 16.2168 10.206 16.2168 10.5938V12C16.2168 12.3883 16.5316 12.7031 16.9199 12.7031C17.3082 12.7031 17.623 12.3883 17.623 12C17.623 11.6123 17.9384 11.2969 18.3261 11.2969C18.7138 11.2969 19.0293 11.6123 19.0293 12V17.625H19.0293C19.0293 17.9032 18.7622 18.2383 18.4795 18.593Z"
                    fill="currentColor" />
                <path
                    d="M9.89062 0C9.50231 0 9.1875 0.314812 9.1875 0.703125V2.10938C9.1875 2.49769 9.50231 2.8125 9.89062 2.8125C10.2789 2.8125 10.5938 2.49769 10.5938 2.10938V0.703125C10.5938 0.314812 10.2789 0 9.89062 0Z"
                    fill="currentColor" />
                <path
                    d="M13.6946 1.1122C13.4201 0.837602 12.9749 0.837602 12.7003 1.1122L11.7059 2.10655C11.4314 2.38115 11.4314 2.82632 11.7059 3.10091C11.9804 3.37551 12.4257 3.37551 12.7003 3.10091L13.6946 2.10655C13.9692 1.83196 13.9692 1.38679 13.6946 1.1122Z"
                    fill="currentColor" />
                <path
                    d="M8.06966 2.10655L7.0753 1.1122C6.80076 0.837602 6.35554 0.837602 6.08095 1.1122C5.80635 1.38679 5.80635 1.83196 6.08095 2.10655L7.0753 3.10091C7.34985 3.37551 7.79512 3.37551 8.06966 3.10091C8.34426 2.82632 8.34426 2.38115 8.06966 2.10655Z"
                    fill="currentColor" />
                <path
                    d="M14.8125 4.21875H13.4062C13.0179 4.21875 12.7031 4.53356 12.7031 4.92188C12.7031 5.31019 13.0179 5.625 13.4062 5.625H14.8125C15.2008 5.625 15.5156 5.31019 15.5156 4.92188C15.5156 4.53356 15.2008 4.21875 14.8125 4.21875Z"
                    fill="currentColor" />
                <path
                    d="M6.375 4.21875H4.96875C4.58044 4.21875 4.26562 4.53356 4.26562 4.92188C4.26562 5.31019 4.58044 5.625 4.96875 5.625H6.375C6.76331 5.625 7.07813 5.31019 7.07813 4.92188C7.07813 4.53356 6.76331 4.21875 6.375 4.21875Z"
                    fill="currentColor" />
            </svg>
        </div>
        <p class="text-14 text-capitalizes fw-semibold text-subtitle m-0 pb-0">
            {{ _trans('common.Press and hold check out') }}
        </p>
    </div>
    {{-- /Message how to hold now --}}

    <x-attendance-alert type="checkout" :modal="@$modal" />
@endif
{{-- End Check Out Buttons --}}
