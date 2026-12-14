@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="row">
        <div class="col-xxl-12">
            <x-container :title="@$title">
                <div class="row mb-5">
                    {{-- Auto Backup Section --}}
                    <div class="col-md-6 mb-4 mb-md-0">
                        <div class="p-4 border rounded h-100">
                            <div class="d-flex flex-column mb-3">
                                <x-common.icons name="download" class="text-success mb-2" size="32" stroke-width="1.5" />
                                <span class="text-14 fw-semibold mb-2">{{ _trans('common.Auto Backup') }}</span>
                                <span class="text-12 text-subtitle mb-3">
                                    {{ _trans('common.Automatic database backups are scheduled to run on the last day of every month at 11:59 PM. Please ensure your Laravel scheduler is running on your server using cron job or supervisor. Add this line to your crontab.') }}
                                </span>
                                <code class="d-block mt-1 p-2 bg-light rounded">59 23 L * * php
                                    {{ base_path() }}/artisan schedule:run >> /dev/null 2>&1</code>
                            </div>
                        </div>
                    </div>

                    {{-- Manual Backup Section --}}
                    <div class="col-md-6">
                        <div class="d-flex flex-column p-4 border rounded h-100">
                            <x-common.icons name="server" class="text-primary mb-2" size="32" stroke-width="1.5" />
                            <span class="text-14 fw-semibold mb-2">{{ _trans('common.Manual Backup') }}</span>
                            <span class="text-12 text-subtitle mb-3">
                                {{ _trans('common.Create an instant backup of your database at any time. This manual backup will be saved and available for download in the backup history below.') }}
                            </span>
                            <x-form.button :title="'Backup Now'" :id="'createBackupBtn'" type="button"></x-form.button>
                        </div>
                    </div>

                    <div class="quick-tips-bg p-16 radius-8 my-2">
                        <h4 class="text-title text-16 font-weight-600">{{ _trans('common.Note:') }}</h4>

                        <p class="mb-0">
                            {{ _trans('common.Please at first run the quee work, then you can run the scheduler job. This will check the status of the database backup and update the status in the database.') }}
                        </p><br>
                        <p class="mb-0">
                            {{ _trans('common.Please ensure mysqldump is installed and properly configured for MySQL database backups.') }}
                        </p><br>
                        <p class="mb-0">
                            {{ _trans('common.Please ensure pg_client (PostgreSQL client tools) is installed and accessible in your system path for PostgreSQL database backups.') }}
                        </p><br>
                        <p class="mb-0">
                            {{ _trans('common.If these tools are missing, backups may fail. Please install them and verify they are available in the server environment.') }}
                        </p>
                    </div>

                </div>
                {{-- Backup History Table --}}
                <x-table :bulkAction="false" :exportOption="false" permission="database_backup_download" :searchBox="false"
                    :searchButton="false" :paginationSize="false">
                    <table class="table table-bordered" id="table">
                        <thead class="thead">
                            <tr>
                                <th>{{ _trans('common.SL') }}</th>
                                <th>{{ _trans('common.Name') }}</th>
                                <th>{{ _trans('common.Date') }}</th>
                                <th>{{ _trans('common.Download Size') }}</th>
                                <th>{{ _trans('common.Status') }}</th>
                                <th class="w-90 no-export">{{ _trans('common.Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="tbody">
                            @forelse (@$backups as $backup)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $backup->file_name }}</td>
                                    <td>{{ formatDate($backup->created_at) }}</td>
                                    <td>{{ $backup->download_size ?? 'N/A' }}
                                    </td>
                                    <td>
                                        <x-common.badge :status="$backup->status ?? 'completed'" />
                                    </td>
                                    <td class="text-center no-export">
                                        <x-table.action :permissions="['database_backup_download', 'database_backup_delete']">
                                            <x-table.action.item :route="['database.backup.download', ['backup' => $backup->id]]" icon="download" title="Download"
                                                permission="database_backup_download" />
                                            <x-table.action.delete url="{{ route('database.backup.delete', $backup->id) }}"
                                                permission="database_backup_delete" />
                                        </x-table.action>
                                    </td>
                                </tr>
                            @empty
                                <x-table.empty :colspan="6" />
                            @endforelse
                        </tbody>
                    </table>
                </x-table>
                <x-table.pagination :data="@$backups"></x-table.pagination>
            </x-container>
        </div>
    </div>

    {{-- Backup Progress Modal --}}
    <div class="modal fade" id="backupProgressModal" tabindex="-1" aria-labelledby="backupProgressModalLabel"
        aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header modal-header-style mb-3">
                    <h5 class="modal-title text-white" id="backupProgressModalLabel">
                        <x-common.icons name="server" class="text-white me-2" size="20" stroke-width="1.5" />
                        {{ _trans('common.Creating Database Backup') }}
                    </h5>
                    <button type="button" class="btn-close" id="closeBackupModal" data-bs-dismiss="modal"
                        aria-label="Close" style="display: none;">
                        <i class="las la-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <div id="backupSpinner" class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">{{ _trans('common.Loading...') }}</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-14 fw-semibold"
                                id="backupStatusText">{{ _trans('common.Initializing backup process...') }}</span>
                            <span class="text-14 fw-bold text-primary" id="progressPercentage">0%</span>
                        </div>
                        <div class="progress" style="height: 25px;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                                role="progressbar" id="backupProgressBar" style="width: 0%" aria-valuenow="0"
                                aria-valuemin="0" aria-valuemax="100">
                                <span id="progressText" class="fw-semibold">0%</span>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info" id="backupMessage" style="display: none;">
                        <div id="backupMessageText"></div>
                    </div>
                </div>
                <div class="modal-footer" id="backupModalFooter" style="display: none;">
                    <button type="button" class="btn btn-primary"
                        data-bs-dismiss="modal">{{ _trans('common.Close') }}</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        $(document).ready(function() {
            let progressInterval;
            let currentProgress = 0;
            let isBackupInProgress = false;
            let backupTimeout;

            function stopProgressInterval() {
                if (progressInterval) {
                    clearInterval(progressInterval);
                    progressInterval = null;
                }
            }

            function resetBackupState() {
                stopProgressInterval();
                if (backupTimeout) {
                    clearTimeout(backupTimeout);
                    backupTimeout = null;
                }
                isBackupInProgress = false;
                currentProgress = 0;
            }

            $('#createBackupBtn').on('click', function() {
                // Prevent multiple simultaneous requests
                if (isBackupInProgress) {
                    return;
                }

                isBackupInProgress = true;
                currentProgress = 0;
                $('#backupProgressBar').css('width', '0%').attr('aria-valuenow', 0);
                $('#progressPercentage').text('0%');
                $('#progressText').text('0%');
                $('#backupStatusText').text('{{ _trans('common.Initializing backup process...') }}');
                $('#backupSpinner').show();
                $('#backupMessage').hide();
                $('#backupModalFooter').hide();
                $('#closeBackupModal').hide();
                $('#createBackupBtn').prop('disabled', true);

                // Clear any existing intervals
                resetBackupState();

                // Show modal
                const backupModal = new bootstrap.Modal(document.getElementById('backupProgressModal'));
                backupModal.show();

                // Start progress simulation
                startProgressSimulation();

                // Set a maximum timeout for the backup (e.g., 10 minutes)
                backupTimeout = setTimeout(function() {
                    stopProgressInterval();
                    isBackupInProgress = false;
                    $('#createBackupBtn').prop('disabled', false);

                    // Update status to timeout error
                    completeProgress(Math.min(currentProgress, 90));
                    $('#backupStatusText').text('{{ _trans('common.Backup timeout') }}');
                    $('#backupMessage').removeClass('alert-info alert-success').addClass(
                        'alert-danger').show();
                    $('#backupMessageText').html(
                        '<i class="bi bi-exclamation-circle me-2"></i>{{ _trans('common.Backup is taking longer than expected. The backup may still be processing in the background. Please check the backup history later.') }}'
                    );
                    $('#backupSpinner').hide();
                    $('#backupModalFooter').show();
                    $('#closeBackupModal').show();
                }, 600000); // 10 minutes timeout

                // Make AJAX request to create backup
                $.ajax({
                    url: '{{ route('database.backup.store') }}',
                    method: 'POST',
                    timeout: 600000, // 10 minutes timeout
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        // Clear timeout
                        if (backupTimeout) {
                            clearTimeout(backupTimeout);
                            backupTimeout = null;
                        }

                        stopProgressInterval();
                        completeProgress(100);

                        // Update status
                        $('#backupStatusText').text(
                            '{{ _trans('common.Backup created successfully!') }}');
                        $('#backupMessage').removeClass('alert-info alert-danger').addClass(
                            'alert-success').show();
                        $('#backupMessageText').html(
                            '<i class="bi bi-check-circle me-2"></i>{{ _trans('common.Backup created successfully') }}'
                        );
                        $('#backupSpinner').hide();
                        $('#backupModalFooter').show();
                        $('#closeBackupModal').show();
                        $('#createBackupBtn').prop('disabled', false);
                        isBackupInProgress = false;
                    },
                    error: function(xhr) {
                        // Clear timeout
                        if (backupTimeout) {
                            clearTimeout(backupTimeout);
                            backupTimeout = null;
                        }

                        stopProgressInterval();

                        // Determine error message
                        let errorMessage =
                            '{{ _trans('common.Backup failed. Please try again.') }}';
                        if (xhr.status === 502 || xhr.status === 504) {
                            errorMessage =
                                '{{ _trans('common.Backup timeout. The backup process is taking too long. Please check if the backup is still processing or try again later.') }}';
                        } else if (xhr.responseJSON?.message) {
                            errorMessage = xhr.responseJSON.message;
                        } else if (xhr.status === 0) {
                            errorMessage =
                                '{{ _trans('common.Network error. Please check your connection and try again.') }}';
                        }

                        // Update status to error
                        completeProgress(Math.min(currentProgress, 90));
                        $('#backupStatusText').text('{{ _trans('common.Backup failed') }}');
                        $('#backupMessage').removeClass('alert-info alert-success').addClass(
                            'alert-danger').show();
                        $('#backupMessageText').html(
                            '<i class="bi bi-exclamation-circle me-2"></i>' + errorMessage);
                        $('#backupSpinner').hide();
                        $('#backupModalFooter').show();
                        $('#closeBackupModal').show();
                        $('#createBackupBtn').prop('disabled', false);
                        isBackupInProgress = false;
                    }
                });
            });

            function startProgressSimulation() {
                currentProgress = 0;
                stopProgressInterval(); // Ensure no duplicate intervals

                progressInterval = setInterval(function() {
                    // Cap progress at 90% during simulation
                    if (currentProgress < 90) {
                        // Gradual increment with randomization
                        let increment = Math.random() * 5 + 2; // 2-7% per interval
                        currentProgress = Math.min(90, currentProgress + increment);
                        updateProgress(currentProgress);

                        // Update status text based on progress
                        if (currentProgress < 30) {
                            $('#backupStatusText').text(
                                '{{ _trans('common.Preparing database backup...') }}');
                        } else if (currentProgress < 60) {
                            $('#backupStatusText').text('{{ _trans('common.Exporting database...') }}');
                        } else if (currentProgress < 90) {
                            $('#backupStatusText').text('{{ _trans('common.Saving backup file...') }}');
                        }
                    } else {
                        // Stop incrementing once we reach 90%
                        stopProgressInterval();
                    }
                }, 500);
            }

            function updateProgress(percent) {
                // Ensure percent is always between 0 and 100
                percent = Math.min(100, Math.max(0, percent));
                currentProgress = percent;

                $('#backupProgressBar').css('width', percent + '%').attr('aria-valuenow', percent);
                const roundedPercent = Math.round(percent);
                $('#progressPercentage').text(roundedPercent + '%');
                $('#progressText').text(roundedPercent + '%');
            }

            function completeProgress(percent) {
                stopProgressInterval();
                updateProgress(percent);
                $('#backupProgressBar').removeClass('progress-bar-animated');
            }

            // Handle modal close
            $('#backupProgressModal').on('hidden.bs.modal', function() {
                resetBackupState();
                $('#createBackupBtn').prop('disabled', false);
                // Reload page to show new backup
                window.location.reload();
            });
        });
    </script>
@endpush
