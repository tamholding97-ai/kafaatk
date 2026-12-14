@extends('layouts.app')
@section('title', @$title)

@section('content')
    {{-- Addon List Section --}}
    <div class="ot-card mb-3">
        <div class="card-title d-flex align-items-center justify-content-between gap-10 flex-wrap mb-20">
            <div class="d-flex align-items-center gap-10">
                <x-common.icons name="shapes" class="text-primary" size="24" stroke-width="1.5"/>
                <h3 class="text-20 fw-semibold mb-0">{{ _trans('common.Addon Manager') }}</h3>
            </div>
            @if ($addons && count($addons) > 0)
                <div class="text-14 text-subtitle">
                    <span class="fw-semibold text-primary">{{ count($addons) }}</span> {{ _trans('common.Addon(s) Installed') }}
                </div>
            @endif
        </div>

        <div class="row g-3">
            {{-- Upload Addon Card - First Item --}}
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="ot-card border radius-8 p-3 h-100 d-flex flex-column upload-addon-card position-relative overflow-hidden transition-all">
                    <form action="{{ route('addons.upload') }}" method="post" enctype="multipart/form-data" id="uploadAddonForm" class="h-100 d-flex flex-column">
                        @csrf

                        {{-- File Input with Drag & Drop UI --}}
                        <div class="flex-grow-1 mb-0">
                            <label for="addon_file_input" class="upload-file-label h-100 w-100 border-2 border-dashed radius-8 p-3 text-center cursor-pointer transition-all d-flex flex-column align-items-center justify-content-center" style="min-height: 120px;">
                                <x-common.icons name="file-upload" class="text-primary mb-2" size="32" stroke-width="1.5"/>
                                <p class="text-12 fw-semibold text-title mb-1">{{ _trans('common.Choose ZIP File') }}</p>
                                <p class="text-9 text-subtitle mb-2 file-name-display">{{ _trans('common.or drag and drop addon file here') }}</p>
                                
                            </label>
                            <input type="file" name="addon_file" id="addon_file_input" accept=".zip" required 
                                class="d-none">
                        </div>

                        {{-- Upload Button --}}
                        <button type="submit" id="uploadBtn" class="btn btn-primary-fill w-100 btn-sm d-flex align-items-center justify-content-center gap-2 shadow-sm d-none mt-3">
                            <x-common.icons name="upload" size="16" stroke-width="2"/>
                            <span class="fw-semibold">{{ _trans('common.Upload & Install') }}</span>
                        </button>
                    </form>
                </div>
            </div>

            {{-- Existing Addons --}}
            @if ($addons && count($addons) > 0)
                @foreach ($addons as $key => $addon)
                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <div class="ot-card border radius-8 p-3 h-100 d-flex flex-column addon-widget position-relative overflow-hidden hover-shadow transition-all">
                            {{-- Main Content: Logo Left, Info Right --}}
                            <div class="d-flex gap-3 mb-3 addon-header">
                                {{-- Icon on Left --}}
                                <div class="addon-icon flex-shrink-0">
                                    <div class="icon-wrapper d-inline-flex align-items-center justify-content-center bg-light radius-8 addon-icon-box">
                                        <img class="img-fluid addon-icon-img" src="{{ $addon['icon'] }}" alt="{{ $addon['name'] }}"
                                            onerror="this.onerror=null; this.src='{{ asset('assets/images/gallery/icon_default.png') }}'">
                                    </div>
                                </div>

                                {{-- Title & Description on Right --}}
                                <div class="flex-grow-1 addon-content">
                                    {{-- Title --}}
                                    <h3 class="text-14 fw-semibold mb-2 addon-title">
                                        <span class="text-title d-block text-truncate" title="{{ $addon['display_name'] ?? $addon['name'] }}">
                                            {{ $addon['display_name'] ?? $addon['name'] }}
                                        </span>
                                    </h3>

                                    {{-- Description --}}
                                    <p class="text-11 text-subtitle mb-0 addon-description">
                                        {{ $addon['description'] }}
                                    </p>
                                </div>
                            </div>

                            {{-- Meta Info --}}
                            <div class="d-flex align-items-center gap-2 mb-auto flex-wrap">
                                <x-common.tyne-badge variant="primary" class="radius-6 fw-semibold">
                                    <x-common.icons name="crown3" size="14" stroke-width="1.5"/>
                                    <span class="text-capitalize">v{{ $addon['version'] }}</span>
                                </x-common.tyne-badge>
                                @if (!empty($addon['author']))
                                    <x-common.tyne-badge variant="secondary" class="radius-6 fw-semibold">
                                        <x-common.icons name="user-profile" size="14" stroke-width="1.5"/>
                                        <span class="text-capitalize">{{ Str::limit($addon['author'], 15) }}</span>
                                    </x-common.tyne-badge>
                                @endif
                            </div>

                            {{-- Divider --}}
                            <hr class="my-3 border-top">

                            {{-- Actions --}}
                            <div class="addon_footer d-flex align-items-center gap-2">
                                @if(!$addon['is_installed'])
                                    {{-- Show Install button for uninstalled modules --}}
                                    <form action="{{ route('addons.startInstall', $addon['name']) }}" method="POST" class="flex-fill">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-success w-100 btn-sm d-flex align-items-center justify-content-center gap-2 addon-install-btn">
                                            <x-common.icons name="download" size="14" stroke-width="1.5"/>
                                            <span class="fw-medium">{{ _trans('common.Install') }}</span>
                                        </button>
                                    </form>
                                @else
                                    @if(config('app.app_demo'))
                                        <div class="premium_addon_activation d-flex align-items-center gap-2 flex-fill" onclick="Toast.fire({icon: 'error', title: '{{ _trans('common.Disabled in demo mode') }}'})">
                                            <label class="switch mb-0">
                                                <input type="checkbox" name="addon_status" {{ $addon['enabled'] ? 'checked' : '' }} value="1" disabled>
                                                <span class="slider round"></span>
                                            </label>
                                            <span class="text-11 fw-medium {{ $addon['enabled'] ? 'text-success' : 'text-muted' }} active_text">
                                                {{ $addon['enabled'] ? _trans('common.Active') : _trans('common.Inactive') }}
                                            </span>
                                        </div>
                                    @else
                                        <div class="premium_addon_activation d-flex align-items-center gap-2 flex-fill">
                                            <label class="switch mb-0">
                                                <input type="checkbox" data-addon-name="{{ $addon['name'] }}" name="addon_status"
                                                    {{ $addon['enabled'] ? 'checked' : '' }} value="1"
                                                    {{ config('app.app_demo') ? 'disabled' : '' }}>
                                                <span class="slider round"></span>
                                            </label>
                                            <span class="text-11 fw-medium {{ $addon['enabled'] ? 'text-success' : 'text-muted' }} active_text">
                                                {{ $addon['enabled'] ? _trans('common.Active') : _trans('common.Inactive') }}
                                            </span>
                                        </div>
                                    @endif
                                    @if(empty($addon['uninstall']) || !in_array($addon['uninstall'], ['disable', 'hidden', 'hide', 'remove']))
                                        @if(config('app.app_demo'))
                                            <a href="javascript:void(0)" class="text-muted text-11 fw-semibold text-decoration-none hover-underline text-nowrap" 
                                                onclick="Toast.fire({icon: 'error', title: '{{ _trans('common.Disabled in demo mode') }}'})">
                                                {{ _trans('common.Uninstall') }}
                                            </a>
                                        @else
                                            <a href="#" class="text-muted text-11 fw-semibold text-decoration-none delete-addon hover-underline text-nowrap" 
                                                data-addon-name="{{ $addon['name'] }}" data-bs-toggle="modal"
                                                data-bs-target="#deleteAddonModal">
                                                {{ _trans('common.Uninstall') }}
                                            </a>
                                        @endif
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            @else
                {{-- No addons message --}}
                <div class="col-12">
                    <div class="text-center py-4">
                        <div class="mb-3">
                            <x-common.icons name="shapes" class="text-muted" size="48" stroke-width="1"/>
                        </div>
                        <h5 class="text-muted mb-2">{{ _trans('common.No addons installed yet') }}</h5>
                        <p class="text-subtitle mb-0">{{ _trans('common.Upload your first addon using the card above') }}</p>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Uninstall Addon Modal --}}
    <div class="checkout-modal modal lead-modal" id="deleteAddonModal" aria-labelledby="modalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content data">
                <div class="modal-header modal-header-style mb-3">
                    <h5 class="modal-title text-white">{{ _trans('common.Uninstall Addon') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                        <i class="las la-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="deleteAddonForm" method="POST">
                        @csrf
                        @method('DELETE')
                        <div class="row g-y-16 pb-4">
                            <div class="col-lg-12">
                                <p class="mb-3">{{ _trans('common.Are you sure you want to uninstall this addon?') }}</p>
                                <p class="mb-0 text-danger fw-semibold" id="addonNameToDeleteDisplay"></p>
                                
                                <div class="alert alert-warning mt-3 mb-0">
                                    <small class="d-flex align-items-start gap-2">
                                        <x-common.icons name="warning" size="16" stroke-width="1.5"/>
                                        <span>{{ _trans('common.This will remove all addon files and delete data from database. This action cannot be undone.') }}</span>
                                    </small>
                                </div>
                            </div>
                            
                            <div class="col-lg-12">
                                <label for="confirmation_input" class="form-label">
                                    {{ _trans('common.To confirm, type') }} <strong id="confirmation_match_text"></strong> {{ _trans('common.below') }}
                                </label>
                                <input type="text" id="confirmation_input" class="form-control" placeholder="{{ _trans('common.Type addon name') }}" autocomplete="off">
                                <div id="confirmation_error" class="text-danger mt-2 text-12 d-none"></div>
                            </div>

                            <div class="modal-footer border-0 m-0 pb-0">
                                <button type="button" class="btn-cancel-soft" data-bs-dismiss="modal">{{ _trans('common.Cancel') }}</button>
                                <button type="submit" id="confirmUninstallBtn" class="btn-primary-fill" disabled>
                                    <x-common.icons name="trash" size="16" stroke-width="1.5"/>
                                    {{ _trans('common.Uninstall') }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('css')
    <style>
        
        .upload-addon-card > form {
            position: relative;
            z-index: 1;
        }
        
        .upload-addon-card:hover {
            transform: translateY(-6px);
            border-color: var(--ot-primary-btn) !important;
        }

        .upload-icon-wrapper {
            transition: all 0.3s ease;
        }
        
        /* Custom File Input Label - Drag & Drop Area */
        .upload-file-label {
            transition: all 0.3s ease;
            cursor: pointer;
            border: 1px dashed #dddddd;
        }
        
        .upload-file-label.drag-over {
            border-color: var(--ot-primary-btn) !important;
            background-color: rgba(59, 130, 246, 0.05) !important;
        }

        .upload-file-label .badge {
            transition: all 0.2s ease;
            background: rgba(59, 130, 246, 0.1) !important;
            color: var(--ot-primary-btn) !important;
            border-color: #93c5fd !important;
        }
        .upload-file-label:hover .badge {
            background: var(--bs-primary) !important;
            color: white !important;
            border-color: var(--bs-primary) !important;
        }
        .cursor-pointer {
            cursor: pointer;
        }
        
        /* Upload Button Enhanced */
        .addon-upload-btn {
            height: 38px;
            font-size: 13px;
            transition: all 0.3s ease;
            background: linear-gradient(135deg, var(--bs-primary) 0%, #0ea5e9 100%);
            border: none;
        }
        .addon-upload-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(var(--bs-primary-rgb), 0.4);
        }
        .addon-upload-btn:active {
            transform: translateY(0);
        }
        
        /* Text Utilities */
        .lh-sm {
            line-height: 1.3;
        }
        .lh-base {
            line-height: 1.6;
        }
        .text-9 {
            font-size: 9px;
        }
        .text-10 {
            font-size: 10px;
        }
        .text-12 {
            font-size: 12px;
        }
        .text-15 {
            font-size: 15px;
        }
        
        /* Card hover effects */
        .addon-widget {
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb !important;
        }
        .addon-widget:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.08) !important;
            border-color: #d1d5db !important;
        }
        .hover-shadow {
            transition: box-shadow 0.3s ease;
        }
        .transition-all {
            transition: all 0.3s ease;
        }
        
        /* Status badge positioning */
        .addon-status-badge {
            top: 8px;
            right: 8px;
            z-index: 10;
        }
        
        /* Header spacing */
        .addon-header {
            margin-top: 8px;
            padding-right: 4px;
        }
        
        /* Icon styling */
        .addon-icon-box {
            width: 56px;
            height: 56px;
        }
        .addon-icon-img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        
        /* Content area */
        .addon-content {
            min-width: 0;
        }
        
        /* Title styling */
        .addon-title {
            line-height: 1.3;
            margin-top: 2px;
        }
        
        /* Description styling */
        .addon-description {
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        /* Install button */
        .addon-install-btn {
            height: 36px;
            border-width: 1.5px;
        }
        
        /* Utility classes */
        .hover-underline:hover {
            text-decoration: underline !important;
        }
    </style>
@endpush

@push('script')
    <script>
        $(document).ready(function() {
            let isRequestInProgress = false;

            // Custom file input handler
            $('#addon_file_input').on('change', function() {
                const fileName = $(this).val().split('\\').pop();
                const $display = $('.file-name-display');
                if (fileName) {
                    $display.html('<i class="text-success">✓</i> ' + fileName)
                        .removeClass('text-subtitle')
                        .addClass('text-success fw-semibold');
                    $('#uploadBtn').removeClass('d-none');
                } else {
                    $display.text('{{ _trans('common.or drag and drop here') }}')
                        .removeClass('text-success fw-semibold')
                        .addClass('text-subtitle');
                    $('#uploadBtn').addClass('d-none');
                }
            });

            // Drag and Drop functionality
            const $uploadLabel = $('.upload-file-label');
            const $fileInput = $('#addon_file_input');
            
            // Prevent default drag behaviors on the entire document
            $(document).on('drag dragstart dragend dragover dragenter dragleave drop', function(e) {
                e.preventDefault();
                e.stopPropagation();
            });

            // Handle drag enter - when file enters the drop zone
            $uploadLabel.on('dragenter', function(e) {
                e.preventDefault();
                e.stopPropagation();
                $(this).addClass('border-primary bg-light');
                $(this).css({
                    'border-color': 'var(--ot-primary-btn)',
                    'background-color': 'rgba(59, 130, 246, 0.05)'
                });
            });

            // Handle drag over - while file is over the drop zone
            $uploadLabel.on('dragover', function(e) {
                e.preventDefault();
                e.stopPropagation();
                $(this).css({
                    'border-color': 'var(--ot-primary-btn)',
                    'background-color': 'rgba(59, 130, 246, 0.05)'
                });
            });

            // Handle drag leave - when file leaves the drop zone
            $uploadLabel.on('dragleave', function(e) {
                e.preventDefault();
                e.stopPropagation();
                $(this).removeClass('border-primary bg-light');
                $(this).css({
                    'border-color': '#dddddd',
                    'background-color': 'transparent'
                });
            });

            // Handle drop - when file is dropped
            $uploadLabel.on('drop', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Remove drag styling
                $(this).removeClass('border-primary bg-light');
                $(this).css({
                    'border-color': '#dddddd',
                    'background-color': 'transparent'
                });

                // Get dropped files
                const files = e.originalEvent.dataTransfer.files;
                
                if (files.length > 0) {
                    const file = files[0];
                    
                    // Validate file type
                    if (file.name.endsWith('.zip')) {
                        // Assign the file to the input
                        $fileInput[0].files = files;
                        
                        // Trigger change event to update UI
                        $fileInput.trigger('change');
                    } else {
                        Toast.fire({
                            icon: 'error',
                            title: 'Please upload a ZIP file only'
                        });
                    }
                }
            });

            // Update addon status text and color
            function updateAddonStatus($container, isChecked) {
                const $statusText = $container.find('.active_text');
                if (isChecked) {
                    $statusText.text('{{ _trans('common.Active') }}');
                    $statusText.removeClass('text-muted').addClass('text-success');
                } else {
                    $statusText.text('{{ _trans('common.Inactive') }}');
                    $statusText.removeClass('text-success').addClass('text-muted');
                }
            }

            // Initialize status text
            $('.premium_addon_activation').each(function() {
                const $checkbox = $(this).find('input[type="checkbox"]');
                updateAddonStatus($(this), $checkbox.is(':checked'));
            });

            // Handle status toggle
            $(document).on('change', '.premium_addon_activation input[type="checkbox"]:not(:disabled)', function() {
                if (isRequestInProgress) {
                    $(this).prop('checked', !$(this).is(':checked'));
                    return;
                }

                const $checkbox = $(this);
                const $container = $checkbox.closest('.premium_addon_activation');
                const isChecked = $checkbox.is(':checked');
                const addonName = $checkbox.data('addon-name');

                if (!addonName) {
                    console.error('Addon name not found');
                    $checkbox.prop('checked', !isChecked);
                    return;
                }

                updateAddonStatus($container, isChecked);
                $checkbox.prop('disabled', true);
                isRequestInProgress = true;

                changeAddonStatus(addonName, isChecked, function(success) {
                    $checkbox.prop('disabled', false);
                    isRequestInProgress = false;

                    if (!success) {
                        $checkbox.prop('checked', !isChecked);
                        updateAddonStatus($container, !isChecked);
                    }
                });
            });

            // Handle delete button click
            $(document).on('click', '.delete-addon', function() {
                const addonName = $(this).data('addon-name');
                
                // Update modal content
                $('#addonNameToDeleteDisplay').text(addonName);
                $('#confirmation_match_text').text(addonName);
                
                // Reset input and button
                $('#confirmation_input').val('');
                $('#confirmUninstallBtn').prop('disabled', true);
                
                // Update form action
                $('#deleteAddonForm').attr('action', `{{ url('addons/delete') }}/${encodeURIComponent(addonName)}`);
            });

            // Handle confirmation input
            $(document).on('keyup', '#confirmation_input', function() {
                const inputVal = $(this).val();
                const addonName = $('#confirmation_match_text').text();
                const $errorMsg = $('#confirmation_error');
                
                if (inputVal === addonName) {
                    $('#confirmUninstallBtn').prop('disabled', false);
                    $errorMsg.addClass('d-none').text('');
                } else {
                    $('#confirmUninstallBtn').prop('disabled', true);
                    if (inputVal.length > 0) {
                        $errorMsg.removeClass('d-none').text('{{ _trans('common.Addon name does not match') }}');
                    } else {
                        $errorMsg.addClass('d-none').text('');
                    }
                }
            });
        });

        function changeAddonStatus(name, status, callback) {
            var _token = $('meta[name="csrf-token"]').attr("content");
            $.ajax({
                url: `{{ route('addons.changeStatus') }}`,
                type: "POST",
                data: {
                    addon: name,
                    status: status,
                    _token: _token
                },
                success: function(data) {
                    if (data.success) {
                        Toast.fire({
                            icon: "success",
                            title: data.message,
                        });
                        setTimeout(function() {
                            window.location.reload();
                        }, 1000);
                    } else {
                        Toast.fire({
                            icon: "error",
                            title: data.message || 'An error occurred',
                        });
                        if (callback) callback(false);
                    }
                },
                error: function(xhr) {
                    let errorMessage = 'An error occurred while updating the addon.';
                    if (xhr?.responseJSON?.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    Toast.fire({
                        icon: "error",
                        title: errorMessage,
                    });
                    if (callback) callback(false);
                },
            });
        }

        // Scroll to upload form if validation error occurred
        @if ($errors->any())
            document.addEventListener('DOMContentLoaded', function() {
                const uploadForm = document.getElementById('uploadAddonForm');
                if (uploadForm) {
                    uploadForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    // Add a subtle shake animation to draw attention
                    uploadForm.classList.add('animate__animated', 'animate__headShake');
                }
            });
        @endif
    </script>
@endpush
