<div class="chat-container ot-card p-0 mb-24">
    <!-- Chat Main Area -->
    <div class="chat-main">
        <div class="chat-main-header">
            <a href="#">
                <button class="sent-btn btn-primary-fill " id="sendBtn">
                    <x-common.icons name="arrow-left" size="20" stroke-width="1.5" />
                </button>
            </a>
            <div class="chat-actions d-flex gap-4 align-items-center">
                <button class="bg-transparent p-0">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                        xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M18.0583 11.917L17.725 16.0837C17.6 17.3587 17.5 18.3337 15.2416 18.3337H4.7583C2.49997 18.3337 2.39997 17.3587 2.27497 16.0837L1.94163 11.917C1.87497 11.2253 2.09163 10.5837 2.4833 10.092L2.49997 10.0753C2.9583 9.51699 3.64997 9.16699 4.42497 9.16699H15.575C16.35 9.16699 17.0333 9.51699 17.4833 10.0587C17.4916 10.067 17.5 10.0753 17.5 10.0837C17.9083 10.5753 18.1333 11.217 18.0583 11.917Z"
                            stroke="#545C66" stroke-width="1.5" stroke-miterlimit="10" />
                        <path
                            d="M2.91797 9.52474V5.23307C2.91797 2.39974 3.6263 1.69141 6.45964 1.69141H7.51797C8.5763 1.69141 8.81797 2.00807 9.21797 2.54141L10.2763 3.95807C10.543 4.30807 10.7013 4.52474 11.4096 4.52474H13.5346C16.368 4.52474 17.0763 5.23307 17.0763 8.06641V9.55807M7.85964 14.1664H12.143"
                            stroke="#545C66" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round"
                            stroke-linejoin="round" />
                    </svg>

                </button>
                <button class="bg-transparent p-0">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                        xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M10 12.5C10.663 12.5 11.2989 12.2366 11.7678 11.7678C12.2366 11.2989 12.5 10.663 12.5 10C12.5 9.33696 12.2366 8.70107 11.7678 8.23223C11.2989 7.76339 10.663 7.5 10 7.5C9.33696 7.5 8.70107 7.76339 8.23223 8.23223C7.76339 8.70107 7.5 9.33696 7.5 10C7.5 10.663 7.76339 11.2989 8.23223 11.7678C8.70107 12.2366 9.33696 12.5 10 12.5Z"
                            stroke="#545C66" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round"
                            stroke-linejoin="round" />
                        <path
                            d="M1.66797 10.7329V9.26621C1.66797 8.39954 2.3763 7.68287 3.2513 7.68287C4.75964 7.68287 5.3763 6.61621 4.61797 5.30787C4.18464 4.55787 4.44297 3.58287 5.2013 3.14954L6.64297 2.32454C7.3013 1.93287 8.1513 2.16621 8.54297 2.82454L8.63463 2.98287C9.38463 4.29121 10.618 4.29121 11.3763 2.98287L11.468 2.82454C11.8596 2.16621 12.7096 1.93287 13.368 2.32454L14.8096 3.14954C15.568 3.58287 15.8263 4.55787 15.393 5.30787C14.6346 6.61621 15.2513 7.68287 16.7596 7.68287C17.6263 7.68287 18.343 8.39121 18.343 9.26621V10.7329C18.343 11.5995 17.6346 12.3162 16.7596 12.3162C15.2513 12.3162 14.6346 13.3829 15.393 14.6912C15.8263 15.4495 15.568 16.4162 14.8096 16.8495L13.368 17.6745C12.7096 18.0662 11.8596 17.8329 11.468 17.1745L11.3763 17.0162C10.6263 15.7079 9.39297 15.7079 8.63463 17.0162L8.54297 17.1745C8.1513 17.8329 7.3013 18.0662 6.64297 17.6745L5.2013 16.8495C4.83805 16.6404 4.57262 16.2957 4.46326 15.891C4.35389 15.4864 4.40953 15.0549 4.61797 14.6912C5.3763 13.3829 4.75964 12.3162 3.2513 12.3162C2.3763 12.3162 1.66797 11.5995 1.66797 10.7329Z"
                            stroke="#545C66" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round"
                            stroke-linejoin="round" />
                    </svg>
                </button>
            </div>
        </div>
        {{-- main chat --}}
        <div class="chat-messages">

            <div class="d-flex flex-column gap-24">
                <div class="ot-card box-shadow-primary">
                    <div class="ticket-header">
                        <div class="ticket-user">
                            <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=32&h=32&fit=crop&crop=face"
                                alt="Staff Member" class="ticket-user-avatar mt-4">
                            <div class="d-flex flex-column">
                                <span class="ticket-user-name text-title text-14 fw-semibold">Allie Harmon</span>
                                <span class="mt-4 text-subtitle text-12">To Danny Amacher (danny@capacity.com) </span>
                            </div>
                        </div>
                        <div class="ticket-datetime">
                            <div class="text-subtitle text-12">July 31, 2025 12:15 PM</div>
                        </div>
                    </div>
                    <div class="ticket-content mt-12">
                        <span class="ticket-event text-title text-14">Applied for Leave</span>
                        <p class="ticket-description text-subtitle mb-0 mt-6">I am writing to formally request a
                            3-day leave from Monday, August 5th to Wednesday, August 7th, 2025, due to personal
                            reasons that require my attention.

                            I have ensured that all my current tasks are up to date, and I will coordinate with
                            my colleague [Colleague Name] to handle any urgent responsibilities during my
                            absence.

                            I kindly request your approval for this leave. Please let me know if you need any
                            additional information or formal documentation.</p>
                    </div>
                </div>

                <div class="ot-card box-shadow-primary">
                    <div class="ticket-header">
                        <div class="ticket-user">
                            <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=32&h=32&fit=crop&crop=face"
                                alt="Staff Member" class="ticket-user-avatar mt-4">
                            <div class="d-flex flex-column">
                                <span class="ticket-user-name text-title text-14 fw-semibold">Allie Harmon</span>
                                <span class="mt-4 text-subtitle text-12">To Danny Amacher (danny@capacity.com) </span>
                            </div>
                        </div>
                        <div class="ticket-datetime">
                            <div class="text-subtitle text-12">July 31, 2025 12:15 PM</div>
                        </div>
                    </div>
                    <div class="ticket-content mt-12">
                        <span class="ticket-event text-title text-14">Applied for Leave</span>
                        <p class="ticket-description text-subtitle mb-0 mt-6">I am writing to formally request a
                            3-day leave from Monday, August 5th to Wednesday, August 7th, 2025, due to personal
                            reasons that require my attention.

                            I have ensured that all my current tasks are up to date, and I will coordinate with
                            my colleague [Colleague Name] to handle any urgent responsibilities during my
                            absence.

                            I kindly request your approval for this leave. Please let me know if you need any
                            additional information or formal documentation.</p>
                    </div>
                </div>

                <div class="ot-card box-shadow-primary">
                    <div class="ticket-header">
                        <div class="ticket-user">
                            <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=32&h=32&fit=crop&crop=face"
                                alt="Staff Member" class="ticket-user-avatar mt-4">
                            <div class="d-flex flex-column">
                                <span class="ticket-user-name text-title text-14 fw-semibold">Allie Harmon</span>
                                <span class="mt-4 text-subtitle text-12">To Danny Amacher (danny@capacity.com) </span>
                            </div>
                        </div>
                        <div class="ticket-datetime">
                            <div class="text-subtitle text-12">July 31, 2025 12:15 PM</div>
                        </div>
                    </div>
                    <div class="ticket-content mt-12">
                        <span class="ticket-event text-title text-14">Applied for Leave</span>
                        <p class="ticket-description text-subtitle mb-0 mt-6">I am writing to formally request a
                            3-day leave from Monday, August 5th to Wednesday, August 7th, 2025, due to personal
                            reasons that require my attention.

                            I have ensured that all my current tasks are up to date, and I will coordinate with
                            my colleague [Colleague Name] to handle any urgent responsibilities during my
                            absence.

                            I kindly request your approval for this leave. Please let me know if you need any
                            additional information or formal documentation.</p>
                    </div>
                </div>
            </div>

        </div>
        {{-- text submit --}}
        <div class="chat-input-container">
            <div class="input-wrapper">
                <textarea class="message-textarea" placeholder="Type your message..." id="messageInput"></textarea>
                <div class="bottom-actions">
                    <div class="left-actions">
                        <button class="action-button" id="imageBtn">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M15.8333 2.5H4.16667C3.24619 2.5 2.5 3.24619 2.5 4.16667V15.8333C2.5 16.7538 3.24619 17.5 4.16667 17.5H15.8333C16.7538 17.5 17.5 16.7538 17.5 15.8333V4.16667C17.5 3.24619 16.7538 2.5 15.8333 2.5Z"
                                    stroke="#545C66" stroke-width="1.5" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path
                                    d="M7.4987 9.16659C8.41917 9.16659 9.16536 8.42039 9.16536 7.49992C9.16536 6.57944 8.41917 5.83325 7.4987 5.83325C6.57822 5.83325 5.83203 6.57944 5.83203 7.49992C5.83203 8.42039 6.57822 9.16659 7.4987 9.16659Z"
                                    stroke="#545C66" stroke-width="1.5" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path
                                    d="M17.5 12.5001L14.9283 9.92841C14.6158 9.61595 14.1919 9.44043 13.75 9.44043C13.3081 9.44043 12.8842 9.61595 12.5717 9.92841L5 17.5001"
                                    stroke="#545C66" stroke-width="1.5" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>

                            <span>Use Image</span>
                        </button>
                        <button class="action-button" id="attachBtn">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path d="M11.0273 16.8767L17.499 10.25" stroke="#545C66" stroke-width="1.5"
                                    stroke-linecap="round" stroke-linejoin="round" />
                                <path
                                    d="M13.3338 5.0001L6.32209 12.1551C6.00964 12.4676 5.83411 12.8915 5.83411 13.3334C5.83411 13.7754 6.00964 14.1992 6.32209 14.5118C6.63464 14.8242 7.05848 14.9997 7.50042 14.9997C7.94236 14.9997 8.36621 14.8242 8.67876 14.5118L15.6904 7.35677C16.3153 6.73168 16.6664 5.88398 16.6664 5.0001C16.6664 4.11622 16.3153 3.26853 15.6904 2.64344C15.0653 2.01853 14.2176 1.66748 13.3338 1.66748C12.4499 1.66748 11.6022 2.01853 10.9771 2.64344L3.96459 9.7976C3.02683 10.7354 2.5 12.0072 2.5 13.3334C2.5 14.6596 3.02683 15.9315 3.96459 16.8693C4.90235 17.807 6.17423 18.3339 7.50042 18.3339C8.82662 18.3339 10.0985 17.807 11.0363 16.8693"
                                    stroke="#545C66" stroke-width="1.5" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>

                            <span>Add Attachment</span>
                        </button>
                        <button class="action-button" id="emojiBtn">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_768_5681)">
                                    <path
                                        d="M10.0013 18.3334C14.6037 18.3334 18.3346 14.6025 18.3346 10.0001C18.3346 5.39771 14.6037 1.66675 10.0013 1.66675C5.39893 1.66675 1.66797 5.39771 1.66797 10.0001C1.66797 14.6025 5.39893 18.3334 10.0013 18.3334Z"
                                        stroke="#545C66" stroke-width="1.5" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                    <path
                                        d="M6.66797 11.6667C6.66797 11.6667 7.91797 13.3334 10.0013 13.3334C12.0846 13.3334 13.3346 11.6667 13.3346 11.6667"
                                        stroke="#545C66" stroke-width="1.5" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                    <path d="M7.5 7.5H7.50875" stroke="#545C66" stroke-width="1.5"
                                        stroke-linecap="round" stroke-linejoin="round" />
                                    <path d="M12.5 7.5H12.5088" stroke="#545C66" stroke-width="1.5"
                                        stroke-linecap="round" stroke-linejoin="round" />
                                </g>
                                <defs>
                                    <clipPath id="clip0_768_5681">
                                        <rect width="20" height="20" fill="white" />
                                    </clipPath>
                                </defs>
                            </svg>

                            <span>Emoji</span>
                        </button>
                    </div>

                    <button class="sent-btn btn-primary-fill " id="sendBtn">
                        <x-common.icons name="arrow_up" class="" size="20" stroke-width="1.5" />
                    </button>
                </div>
            </div>
        </div>
        <input type="file" id="imageInput" accept="image/*" style="display: none;">
        <input type="file" id="fileInput" accept="*/*" style="display: none;">
        {{-- new --}}
    </div>
    <!-- Chat Sidebar -->
    <div class="chat-sidebar p-4">
        <div class="">
            <div class="pt-16 pb-16">
                <div class="d-flex flex-column justify-content-between align-items-center">
                    <div class="d-flex flex-column justify-content-start align-items-center gap-30">
                        <a href="" class="d-flex flex-column align-items-center">
                            <div class="profile-img position-relative">
                                <div class="border rounded-circle wh-90 mb-6 overflow-hidden bg-primary">
                                    <img class="img-fluid" src="" alt="">
                                </div>
                            </div>
                            <p class="text-14 fw-semibold text-title mb-0">Bessie Cooper</p>
                            <span class="text-14 fw-semibold text-primary">#ST6001</span>
                        </a>
                        <div class="d-flex flex-column justify-content-center align-items-center gap-1">
                            <div class="d-flex align-items-center gap-10 mb-8">
                                <x-common.tyne-badge :data="['new' => 'success']" :status="'Open'" variant="success"
                                    class="fw-semibold radius-20 support-ticket-badge" />
                                <x-common.tyne-badge :data="['warning' => 'warning']" :status="'Medium'" variant="warning"
                                    class="fw-semibold radius-20 support-ticket-badge" />
                                <a href="#">
                                    <x-common.tyne-badge :data="['secondary' => 'secondary']" variant="secondary"
                                        class="radius-20 support-ticket-badge text-subtitle">
                                        <x-common.icons name="login2" class="text-subtitle me-1" size="15"
                                            stroke-width="1.5" class="rotate-90" />
                                        {{ 'document.pdf' }}
                                    </x-common.tyne-badge>
                                </a>
                            </div>
                            <a href="" class="text-14 fw-semibold text-title mb-0">Hrm Upgrade v1.1.1
                                to 1.1.2</a>
                            <span class="text-subtitle">Create: Jul 29, 2025 | Last update: 3 days
                                ago</span>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-16 mt-30">
                        <p class="mb-0 d-flex align-items-end gap-6">
                            <x-common.icons name="message" class="text-subtitle" size="18"
                                stroke-width="1.5" />
                            <span class="text-14">10 Responses</span>
                        </p>
                        <p class="mb-0 d-flex align-items-end gap-6">
                            <x-common.icons name="text-document" class="text-subtitle" size="18"
                                stroke-width="1.5" />
                            <span class="text-14">Documents</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@push('script')
    <script>
        $(document).ready(function() {
            const $messageInput = $('#messageInput');
            const $sendBtn = $('#sendBtn');
            // Auto-resize textarea
            $messageInput.on('input', function() {
                $(this).css({
                    height: 'auto',
                    'max-height': '300px'
                });
                $(this).css('height', this.scrollHeight + 'px');
            });

            // Handle keyboard shortcuts
            $messageInput.on('keydown', function(e) {
                if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
                    sendMessage();
                }
            });

            // Button event listeners
            $('#imageBtn').on('click', function() {
                $('#imageInput').click();
            });

            $('#attachBtn').on('click', function() {
                $('#fileInput').click();
            });

            $sendBtn.on('click', function() {
                sendMessage();
            });

            function sendMessage() {
                const message = $messageInput.val().trim();
                if (message) {
                    $messageInput.val('');
                    $messageInput.css('height', 'auto');
                }
            }
        });
    </script>
@endpush
