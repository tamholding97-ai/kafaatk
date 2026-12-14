@extends('layouts.app')
@section('title', @$title)
@section('content')
    <x-container :title="@$title">
        <div class="row">
            @foreach ($integrations as $integration)
                @if ($integration?->has_permission == null ? true : hasPermission($integration?->has_permission))
                    <div class="col-xl-3 mb-20">
                        <div class="ot-card border credential-card radius-8 p-24 d-flex flex-column h-100">
                            <div class="icon border rounded-circle wh-40 mb-16 overflow-hidden">
                                <img class="img-fluid" src="{{ getFilePath($integration->image) }}" alt="github">
                            </div>

                            <h3 class="text-16 fw-semibold">
                                {{ $integration->name }}
                            </h3>
                            <div class="note_body flex-grow-1">
                                <p class="note-widget-content text-14 font-normal mb-15 text-subtile lh-base line-clamp-5 ">
                                    {{ $integration->short_description }}
                                </p>
                            </div>
                            <div class="border-top mt-0 mb-16"></div>
                            <div class="note-widget-footer d-flex align-items-center gap-10">
                                <div class="flex-fill">
                                    <x-common.badge :status="$integration->is_configured" :data="['configured' => 'success', 'not_configured' => 'secondary']" :icon="['configured' => 'play', 'not_configured' => 'warning']" />
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="tyne-badge icon" variant="secondary" size="icon" title=""
                                        data-bs-toggle="offcanvas" data-bs-target="#canvas_{{ $integration->slug }}"
                                        aria-controls="offcanvasRight" onclick="openCanvas('{{ $integration->slug }}')">
                                        <a href="javascript:void(0)">
                                            <x-common.icons name="settings" class="" size="16"
                                                stroke-width="1.5" />
                                        </a>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </x-container>

    @foreach ($integrations as $integration)
        @if ($integration?->has_permission == null ? true : hasPermission($integration?->has_permission))
            <div class="offcanvas offcanvas-end offcanvas_select2 " tabindex="-1" id="canvas_{{ $integration->slug }}"
                aria-labelledby="offcanvasRightLabel">

                <div class="offcanvas-header">
                    <div class="d-flex align-items-center gap-2">
                        <div class="icon border rounded-circle wh-40 overflow-hidden">
                            <img class="img-fluid" src="{{ getFilePath($integration->image) }}" alt="github">
                        </div>
                        <h5 id="offcanvasRightLabel" class="mb-0">{{ $integration->name }}</h5>
                    </div>
                    <button type="button" class="btn-close btn-canvas text-reset" data-bs-dismiss="offcanvas"
                        aria-label="Close"></button>
                </div>

                <div class="accordion accordion-flush accordion-style2" id="accordionFlushExample">
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="flush-headingOne">
                            <button class="accordion-button collapsed text-title fw-semibold text-16 mb-0 pb-0 text-primary"
                                type="button" data-bs-toggle="collapse" data-bs-target="#flush-collapseOne"
                                aria-expanded="false" aria-controls="flush-collapseOne">
                                {{ _trans('common.Documentations') }}
                            </button>
                        </h2>
                        <div id="flush-collapseOne" class="accordion-collapse collapse" aria-labelledby="flush-headingOne"
                            data-bs-parent="#accordionFlushExample">
                            <div class="accordion-body  pb-0">
                                <ul class="list" type="disc">
                                    @foreach ($integration->integration_steps as $key => $step)
                                        <li class="text-subtitle list-style-none fw-medium mb-10 text-14">
                                            <x-common.badge status="info" :title="$key" /> {{ $step }}
                                        </li>
                                    @endforeach
                                </ul>

                            </div>
                        </div>
                    </div>
                </div>
                <div class="offcanvas-body mb-20">

                    @include('settings.google-calendar-auth', [
                        'integration' => $integration,
                    ])

                    @include('settings.zoom-auth', [
                        'integration' => $integration,
                    ])

                    <form id="form" action="{{ route('manage.integrations.update') }}" method="post"
                        class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-92 hide-scrollbar"
                        enctype="multipart/form-data">
                        @csrf
                        <div class="row g-y-16 mb-30">
                            @csrf

                            @foreach ($integration->settings as $value)
                                @php
                                    // Hide automated token fields (managed by OAuth process)
                                    $hiddenFields = [
                                        // Google Calendar tokens
                                        'google_access_token',
                                        'google_refresh_token',
                                        'google_token_expires_at',
                                        // Zoom tokens
                                        'zoom_access_token',
                                        'zoom_refresh_token',
                                        'zoom_token_expires_at',
                                    ];
                                    $shouldHide = in_array($value->key, $hiddenFields);
                                @endphp

                                @if (!$shouldHide)
                                    <x-form.dynamic-input :value="$value" type="integration" />
                                    <input type="hidden" name='{{ $value->key . '[integration]' }}'
                                        value="{{ $value->integration_slug ?? '' }}">
                                @endif
                            @endforeach
                        </div>
                        <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
                            <div class="mx-4">
                                <x-form.button></x-form.button>
                            </div>
                        </div>
                    </form>

                </div>
            </div>
        @endif
    @endforeach
@endsection

@push('script')
    <script>
        function openCanvas(slug) {
            var canvas = document.getElementById("canvas_" + slug);
            canvas.classList.add("show");
        }

        document.addEventListener("DOMContentLoaded", function() {
            const urlParams = new URLSearchParams(window.location.search);
            const integrationSlug = urlParams.get('integration');

            if (integrationSlug) {
                openCanvas(integrationSlug);
            }
        });
    </script>
@endpush
