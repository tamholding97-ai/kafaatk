@extends('layouts.app')
@section('title', @$title)

@section('content')
    <div class="row">
        <div class="col-lg-6 mx-auto">
            <div class="ot-card mb-3">
                <div class="bg-white p-24 rounded-lg shadow-md" id="notice-content">
                    <!-- Logo + Org -->
                    <div class="text-center">
                        <div class="d-flex justify-content-center">
                            <a href="{{ route('staff.dashboard') }}" class="img-tag sidebar-logo">
                                <img class="full-logo" src="{{ globalSetting('logo', 'brand') }}"
                                     alt="trustedhrm">
                            </a>
                        </div>
                        <p class="text-sm text-subtitle mb-0 mt-8">{{ globalSetting('company_address', 'brand') }}</p>
                        <p class="mb-0">Call: {{ globalSetting('company_phone', 'brand') }} | Email:
                            {{ globalSetting('company_email', 'brand') }} | Web:
                            {{ globalSetting('company_domain', 'brand') }} </p>
                    </div>

                    <div class="border-bottom border-primary mb-18 mt-32 w-full"></div>

                    <!-- Notice Date -->
                    <p class="text-subtitle">{{ formatDate($notice->date) }}</p>

                    <!-- Notice Heading -->
                    <h3 class="text-title fs-3 fw-bold text-uppercase text-center mb-16">Notice</h3>
                    <h5 class="text-title text-16  text-primary fw-semibold text-capitalize mb-16">{{ $notice->title }}</h5>

                    <!-- Notice Body -->
                    <div class="text-subtitle text-base leading-relaxed text-editor-image">
                        {!! $notice->description !!}
                    </div>

                    <!-- Signature -->
                    <div class="mt-70">
                        @if (@$notice->signature)
                            <!-- Digital Signature -->
                            <img src="{{ $notice->signature }}" alt="Signature" class="w-80 h-80 d-block mb-4"/>
                            <p class="text-title text-17 fw-bold mb-0">{{ $notice->createdBy->name }}</p>
                            <p class="text-subtitle mb-0">{{ $notice->createdBy?->designation?->title ?? '—' }}</p>
                        @else
                            <!-- Manual Signature -->
                            <div class="mt-50 d-flex align-items-center justify-content-between">
                                <div class="signature">
                                    <div class="border-bottom border-primary mb-10 mt-32 min-w-100"></div>
                                    <span class="fw-semibold">{{ @$notice->createdBy->name }}</span>
                                    <p class="mb-0">{{ @$notice->createdBy->designation->title }}</p>
                                </div>
                            </div>
                            {{-- / --}}
                        @endif
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-center gap-23 align-items-center mt-32 mb-30">
                <a href="#" onclick="printNotice()" class="btn-primary-outline">
                    <span>Print </span>
                </a>
                <a href="{{ route('notice.download', $notice->id) }}" class="btn-primary-fill">
                    <x-common.icons name="download" class="" size="16" stroke-width="1.5"/>
                    <span>Download</span>
                </a>
            </div>
        </div>
    </div>
@endsection
@push('script')
    <script>
        function printNotice() {
            const printContents = document.getElementById('notice-content').innerHTML;
            const originalContents = document.body.innerHTML;

            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            location.reload();
        }
    </script>
@endpush
