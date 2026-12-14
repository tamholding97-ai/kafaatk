@extends('layouts.app')
@section('title', @$title)

@section('content')
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-8">
                {{-- Header Section --}}
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <a href="{{ route('addons.index') }}" class="btn btn-light btn-sm d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; border-radius: 10px;">
                            <i class="las la-arrow-left" style="font-size: 18px;"></i>
                        </a>
                        <div>
                            <h2 class="text-24 fw-bold mb-1" style="color: #1a1a1a;">{{ _trans('common.Install Addon') }}</h2>
                            <p class="text-14 text-muted mb-0">Review and install your addon package</p>
                        </div>
                    </div>
                </div>

                <div class="ot-card" style="border: 1px solid #e5e7eb; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border-radius: 12px; padding: 24px;">
                    {{-- Addon Info Card --}}
                    <div class="mb-3" style="background: #fafbfc; border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px;">
                        <div class="d-flex align-items-start gap-3">
                            <div class="d-flex align-items-center justify-content-center" style="width: 64px; height: 64px; background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 10px;">
                                <i class="las la-puzzle-piece" style="font-size: 32px; color: #667eea;"></i>
                            </div>
                            <div class="flex-fill">
                                <h3 class="text-18 fw-bold mb-2" style="color: #1a1a1a;">{{ $addon_info['name'] ?? 'Unknown Addon' }}</h3>

                                @if (!empty($addon_info['description']))
                                    <p class="text-13 text-muted mb-3" style="line-height: 1.5;">{{ $addon_info['description'] }}</p>
                                @endif

                                <div class="d-flex flex-wrap gap-2">
                                    @if (!empty($addon_info['version']))
                                        <span class="badge" style="background: #f1f5f9; color: #475569; padding: 4px 10px; border-radius: 6px; font-weight: 500; font-size: 12px;">
                                            <i class="las la-tag me-1"></i>v{{ $addon_info['version'] }}
                                        </span>
                                    @endif

                                    @if (!empty($addon_info['author']))
                                        <span class="badge" style="background: #f1f5f9; color: #475569; padding: 4px 10px; border-radius: 6px; font-weight: 500; font-size: 12px;">
                                            <i class="las la-user me-1"></i>{{ $addon_info['author'] }}
                                        </span>
                                    @endif

                                    <span class="badge" style="background: #f1f5f9; color: #475569; padding: 4px 10px; border-radius: 6px; font-weight: 500; font-size: 12px;">
                                        <i class="las la-folder me-1"></i>{{ $root_folder }}
                                    </span>
                                </div>

                                @if (!empty($addon_info['keywords']) && is_array($addon_info['keywords']))
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        @foreach ($addon_info['keywords'] as $keyword)
                                            <span class="badge" style="background: #eff6ff; color: #1e40af; padding: 3px 8px; border-radius: 4px; font-weight: 400; font-size: 11px;">{{ $keyword }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Validation Status --}}
                    <div class="mb-3" style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; padding: 18px;">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: #22c55e; border-radius: 8px;">
                                <i class="las la-check-circle" style="font-size: 22px; color: #fff;"></i>
                            </div>
                            <div>
                                <h5 class="text-16 fw-bold mb-0" style="color: #166534;">{{ _trans('common.Validation Passed') }}</h5>
                                <p class="text-13 text-muted mb-0">All required files are present</p>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-6 col-md-3">
                                <div class="d-flex align-items-center gap-2 p-2 rounded" style="background: #ffffff; border: 1px solid #d1fae5;">
                                    <i class="las la-check-circle" style="color: #22c55e; font-size: 16px;"></i>
                                    <span class="text-12 fw-medium" style="color: #166534;">composer.json</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="d-flex align-items-center gap-2 p-2 rounded" style="background: #ffffff; border: 1px solid #d1fae5;">
                                    <i class="las la-check-circle" style="color: #22c55e; font-size: 16px;"></i>
                                    <span class="text-12 fw-medium" style="color: #166534;">module.json</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="d-flex align-items-center gap-2 p-2 rounded" style="background: #ffffff; border: 1px solid #d1fae5;">
                                    <i class="las la-check-circle" style="color: #22c55e; font-size: 16px;"></i>
                                    <span class="text-12 fw-medium" style="color: #166534;">permissions.json</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="d-flex align-items-center gap-2 p-2 rounded" style="background: #ffffff; border: 1px solid #d1fae5;">
                                    <i class="las la-check-circle" style="color: #22c55e; font-size: 16px;"></i>
                                    <span class="text-12 fw-medium" style="color: #166534;">sidebar-menu.json</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Warning if addon already exists --}}
                    @if ($already_exists)
                        <div class="alert mb-3" style="background: #fef3c7; border: 1px solid #fbbf24; border-radius: 8px; padding: 14px;">
                            <div class="d-flex align-items-start gap-2">
                                <i class="las la-exclamation-triangle" style="font-size: 20px; color: #d97706;"></i>
                                <div>
                                    <strong class="d-block mb-1" style="color: #92400e; font-size: 14px;">{{ _trans('common.Warning') }}</strong>
                                    <span style="color: #78350f; font-size: 13px;">{{ _trans('common.An addon with this name already exists. Installing will overwrite the existing addon.') }}</span>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if(!$existing_module)
                        {{-- Proceed Installation Section --}}
                        <div id="uploadSection" class="mb-3" style="background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px;">
                            <div class="d-flex align-items-start gap-3">
                                <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background: #667eea; border-radius: 8px;">
                                    <i class="las la-download" style="font-size: 24px; color: #fff;"></i>
                                </div>
                                <div class="flex-fill">
                                    <h5 class="text-16 fw-bold mb-1" style="color: #1a1a1a;">{{ _trans('common.Proceed Installation') }}</h5>
                                    <p class="text-13 text-muted mb-3" style="line-height: 1.5;">
                                        Click the button below to proceed with the installation. This will copy the plugin files from temporary storage to the Modules directory.
                                    </p>
                                    <button type="button" class="btn-primary-outline" id="uploadPluginBtn" onclick="uploadPluginFiles()">
                                        <i class="las la-arrow-right me-1"></i>
                                        {{ _trans('common.Proceed Installation') }}
                                    </button>
                                </div>
                            </div>
                            <div id="uploadStatus" class="mt-3" style="display: none;">
                                <div class="alert alert-success mb-0" style="border-radius: 6px; border: 1px solid #86efac; background: #f0fdf4; padding: 12px;">
                                    <i class="las la-check-circle me-2"></i>
                                    <span id="uploadMessage" style="font-size: 13px;">Plugin files uploaded successfully!</span>
                                </div>
                            </div>
                        </div>
                    @else
                        {{-- Info for existing modules --}}
                        <div class="alert mb-3" style="background: #eff6ff; border: 1px solid #60a5fa; border-radius: 8px; padding: 14px;">
                            <div class="d-flex align-items-start gap-2">
                                <i class="las la-info-circle" style="font-size: 20px; color: #2563eb;"></i>
                                <div>
                                    <strong class="d-block mb-1" style="color: #1e40af; font-size: 14px;">{{ _trans('common.Existing Module') }}</strong>
                                    <span style="color: #1e3a8a; font-size: 13px;">{{ _trans('common.This module is already in your Modules directory. Click Next to begin the installation process.') }}</span>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Installation Wizard --}}
                    <div id="installationWizard" class="mb-3" style="display: none;">
                        <div class="mb-3">
                            <h5 class="text-16 fw-bold mb-1" style="color: #1a1a1a;">
                                <i class="las la-tasks me-2" style="color: #667eea;"></i>
                                {{ _trans('common.Installation Steps') }}
                            </h5>
                            <p class="text-13 text-muted mb-0">Follow the steps below to complete the installation</p>
                        </div>

                        {{-- Progress Bar --}}
                        <div class="mb-3" style="background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-13 fw-semibold" style="color: #475569;">
                                    Step <span id="currentStep">0</span> of <span id="totalSteps">{{ count($install_steps) }}</span>
                                </span>
                                <span class="text-13 fw-bold" id="progressPercent" style="color: #667eea;">0%</span>
                            </div>
                            <div class="progress" style="height: 8px; border-radius: 6px; background: #e5e7eb;">
                                <div class="progress-bar" role="progressbar" id="progressBar" style="width: 0%; background: #667eea; border-radius: 6px; transition: width 0.4s ease;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>

                        {{-- Steps List --}}
                        <div id="stepsList" class="d-flex flex-column gap-3">
                            @foreach ($install_steps as $index => $step)
                                <div class="step-item position-relative" data-step-index="{{ $step['index'] }}" data-step-status="pending" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; transition: all 0.2s ease;">
                                    <div class="d-flex align-items-start gap-3">
                                        <div class="step-icon-wrapper position-relative">
                                            <div class="step-icon d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: #f1f5f9; border: 1px solid #e5e7eb; border-radius: 8px; transition: all 0.2s ease;">
                                                <i class="{{ $step['icon'] }}" style="font-size: 24px; color: #94a3b8; transition: color 0.2s ease;"></i>
                                            </div>
                                            <div class="step-status-badge position-absolute" style="top: -4px; right: -4px; display: none; background: #fff; border-radius: 50%; padding: 2px;">
                                                <i class="las la-check-circle" style="font-size: 20px; color: #22c55e;"></i>
                                            </div>
                                        </div>
                                        <div class="flex-fill">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <span class="step-number badge" style="background: #667eea; color: #fff; padding: 3px 8px; border-radius: 4px; font-weight: 600; font-size: 11px;">{{ $index + 1 }}</span>
                                                <h6 class="text-15 fw-bold mb-0" style="color: #1a1a1a;">{{ $step['title'] }}</h6>
                                            </div>
                                            <p class="text-13 text-muted mb-2" style="line-height: 1.5;">{{ $step['description'] }}</p>
                                            <div class="step-status-text">
                                                <span class="badge" style="background: #f1f5f9; color: #64748b; padding: 4px 10px; border-radius: 6px; font-weight: 500; font-size: 12px;">
                                                    <i class="las la-clock me-1"></i>Pending
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="d-flex gap-3" id="actionButtons">
                        <form action="{{ route('addons.cancel', $token) }}" method="POST" class="flex-fill">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary w-100" id="cancelBtn" style="padding: 10px 20px; border-radius: 8px; font-weight: 500; font-size: 14px;">
                                <i class="las la-times me-2"></i>
                                {{ _trans('common.Cancel') }}
                            </button>
                        </form>

                        <button type="button" class="btn btn-primary flex-fill" id="nextBtn" style="display: none; padding: 10px 20px; border-radius: 8px; font-weight: 500; font-size: 14px;" onclick="executeNextStep()">
                            {{ _trans('common.Next') }}
                            <i class="las la-arrow-right ms-2"></i>
                        </button>

                        <button type="button" class="btn btn-success flex-fill" id="installBtn" style="display: none; padding: 10px 20px; border-radius: 8px; font-weight: 500; font-size: 14px;" onclick="completeInstallation()">
                            <i class="las la-check-circle me-2"></i>
                            {{ _trans('common.Complete Installation') }}
                        </button>
                    </div>

                    {{-- Installation Notes --}}
                    <div class="alert mt-3 mb-0" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px;">
                        <div class="d-flex align-items-start gap-2">
                            <i class="las la-info-circle" style="color: #64748b; font-size: 16px;"></i>
                            <small style="color: #475569; line-height: 1.6;">
                                {{ _trans('common.After installation, the addon will be disabled by default. You can enable it from the Addon Manager.') }}
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    </style>
@endsection

@push('script')
    <script>
        const token = '{{ $token }}';
        const totalSteps = {{ count($install_steps ?? []) }};
        const isExistingModule = {{ $existing_module ? 'true' : 'false' }};
        let currentStepIndex = 0;
        let isProcessing = false;
        let pluginUploaded = isExistingModule;

        // Auto-show wizard for existing modules
        $(document).ready(function() {
            if (isExistingModule) {
                $('#installationWizard').show();
                $('#nextBtn').show();
            }
        });

        // Upload plugin files
        async function uploadPluginFiles() {
            if (isProcessing) {
                return;
            }

            isProcessing = true;
            $('#uploadPluginBtn').prop('disabled', true).html('<i class="las la-spinner la-spin me-2"></i>Uploading...');
            $('#cancelBtn').prop('disabled', true);

            try {
                const response = await $.ajax({
                    url: `{{ route('addons.uploadPlugin', $token) }}`,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    }
                });

                if (response.success) {
                    pluginUploaded = true;
                    $('#uploadStatus').show();
                    $('#uploadMessage').text(response.message);
                    $('#uploadPluginBtn').hide();
                    
                    // Show installation wizard with animation
                    $('#installationWizard').slideDown(400);
                    $('#nextBtn').show();

                    Toast.fire({
                        icon: 'success',
                        title: response.message
                    });
                } else {
                    Toast.fire({
                        icon: 'error',
                        title: response.message || 'Upload failed'
                    });
                    $('#uploadPluginBtn').prop('disabled', false).html('<i class="las la-cloud-upload-alt me-2"></i>{{ _trans('common.Upload Plugin Files') }}');
                }
            } catch (error) {
                Toast.fire({
                    icon: 'error',
                    title: error.responseJSON?.message || 'An error occurred during upload'
                });
                $('#uploadPluginBtn').prop('disabled', false).html('<i class="las la-cloud-upload-alt me-2"></i>{{ _trans('common.Upload Plugin Files') }}');
            } finally {
                isProcessing = false;
                $('#cancelBtn').prop('disabled', false);
            }
        }

        // Update progress bar
        function updateProgress() {
            const progress = totalSteps > 0 ? Math.round((currentStepIndex / totalSteps) * 100) : 0;
            $('#progressBar').css('width', progress + '%').attr('aria-valuenow', progress);
            $('#progressPercent').text(progress + '%');
            $('#currentStep').text(currentStepIndex);
            $('#totalSteps').text(totalSteps);
        }

        // Update step status
        function updateStepStatus(stepIndex, status, message = '') {
            const $stepItem = $(`.step-item[data-step-index="${stepIndex}"]`);
            $stepItem.attr('data-step-status', status);

            const $statusBadge = $stepItem.find('.step-status-badge');
            const $statusText = $stepItem.find('.step-status-text');

            switch (status) {
                case 'in-progress':
                    $statusText.html('<span class="badge" style="background: #667eea; color: #fff; padding: 4px 10px; border-radius: 6px; font-weight: 500; font-size: 12px;"><i class="las la-spinner la-spin me-1"></i>Processing...</span>');
                    break;
                case 'completed':
                    $statusBadge.show();
                    $statusText.html('<span class="badge" style="background: #22c55e; color: #fff; padding: 4px 10px; border-radius: 6px; font-weight: 500; font-size: 12px;"><i class="las la-check me-1"></i>Completed</span>');
                    break;
                case 'failed':
                    $statusText.html(`<span class="badge" style="background: #ef4444; color: #fff; padding: 4px 10px; border-radius: 6px; font-weight: 500; font-size: 12px;"><i class="las la-times me-1"></i>Failed</span>`);
                    if (message) {
                        $statusText.append(`<br><small class="text-danger mt-2 d-block">${message}</small>`);
                    }
                    break;
                case 'skipped':
                    $statusText.html('<span class="badge" style="background: #f1f5f9; color: #64748b; padding: 4px 10px; border-radius: 6px; font-weight: 500; font-size: 12px;"><i class="las la-forward me-1"></i>Skipped</span>');
                    break;
            }
        }

        // Execute next step
        async function executeNextStep() {
            if (!pluginUploaded) {
                Toast.fire({
                    icon: 'warning',
                    title: 'Please upload plugin files first'
                });
                return;
            }

            if (isProcessing || currentStepIndex >= totalSteps) {
                return;
            }

            isProcessing = true;
            $('#nextBtn').prop('disabled', true).html('<i class="las la-spinner la-spin me-2"></i>Processing...');
            $('#cancelBtn').prop('disabled', true);

            const stepElement = $(`.step-item[data-step-index]`).eq(currentStepIndex);
            const stepIndex = stepElement.data('step-index');

            // Update step status to in-progress
            updateStepStatus(stepIndex, 'in-progress');

            try {
                const response = await $.ajax({
                    url: `{{ route('addons.executeStep', $token) }}`,
                    type: 'POST',
                    data: {
                        step_index: stepIndex,
                        _token: '{{ csrf_token() }}'
                    }
                });

                if (response.success) {
                    updateStepStatus(stepIndex, response.data?.skipped ? 'skipped' : 'completed');
                    currentStepIndex++;
                    updateProgress();

                    // Check if all steps are completed
                    if (currentStepIndex >= totalSteps) {
                        $('#nextBtn').hide();
                        $('#installBtn').show();
                    } else {
                        $('#nextBtn').prop('disabled', false).html('{{ _trans('common.Next') }} <i class="las la-arrow-right ms-2"></i>');
                    }
                } else {
                    updateStepStatus(stepIndex, 'failed', response.message);
                    Toast.fire({
                        icon: 'error',
                        title: response.message || 'Step execution failed'
                    });
                }
            } catch (error) {
                updateStepStatus(stepIndex, 'failed', error.responseJSON?.message || 'An error occurred');
                Toast.fire({
                    icon: 'error',
                    title: error.responseJSON?.message || 'An error occurred while executing the step'
                });
            } finally {
                isProcessing = false;
                $('#cancelBtn').prop('disabled', false);
            }
        }

        // Complete installation
        async function completeInstallation() {
            if (isProcessing) {
                return;
            }

            isProcessing = true;
            $('#installBtn').prop('disabled', true).html('<i class="las la-spinner la-spin me-2"></i>{{ _trans('common.Completing...') }}');
            $('#cancelBtn').prop('disabled', true);

            try {
                const response = await $.ajax({
                    url: `{{ route('addons.completeInstall', $token) }}`,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    }
                });

                if (response.success) {
                    Toast.fire({
                        icon: 'success',
                        title: response.message || 'Addon installed successfully!'
                    });

                    // Redirect to addon manager after a short delay
                    setTimeout(() => {
                        window.location.href = '{{ route('addons.index') }}';
                    }, 1500);
                } else {
                    Toast.fire({
                        icon: 'error',
                        title: response.message || 'Installation failed'
                    });
                    $('#installBtn').prop('disabled', false).html('<i class="las la-check-circle me-2"></i>{{ _trans('common.Complete Installation') }}');
                    $('#cancelBtn').prop('disabled', false);
                    isProcessing = false;
                }
            } catch (error) {
                Toast.fire({
                    icon: 'error',
                    title: error.responseJSON?.message || 'An error occurred during installation'
                });
                $('#installBtn').prop('disabled', false).html('<i class="las la-check-circle me-2"></i>{{ _trans('common.Complete Installation') }}');
                $('#cancelBtn').prop('disabled', false);
                isProcessing = false;
            }
        }

        // Initialize
        $(document).ready(function() {
            updateProgress();
        });
    </script>
@endpush
