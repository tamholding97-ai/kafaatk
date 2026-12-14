{{-- @extends('layouts.fullpage')

@section('title', @$data['title'])
@section('content')
    <div class="container">
        <div class="row py-5 mt-5 support-section">
            <div class="col-lg-7">
                <h3 class="support-title text-center">Support 24/7</h3>
                <p class="support-text text-center">We are here to assist you around the clock. If you have any
                    questions, concerns, or need help with our products or services, please don't hesitate to
                    reach out to our support team.</p>

                <div class="mt-32 mb-32">
                    <div class="row g-y-20">
                        <div class="col-lg-4 col-md-4 col-sm-6">
                            <div class="support-qr-card">
                                <img class="support-qr"
                                    src="https://api.qrserver.com/v1/create-qr-code/?data={{ globalSetting('company_email', 'brand') }}&size=120x120"
                                    alt="">
                                <div class="text-center">
                                    <h5 class="mb-0 text-24 fw-semibold">Email</h5>
                                    <p class="mb-0">
                                        {{ globalSetting('company_email', 'brand') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-4 col-sm-6">
                            <div class="support-qr-card">
                                <img class="support-qr"
                                    src="https://api.qrserver.com/v1/create-qr-code/?data={{ globalSetting('company_domain', 'brand') }}&size=120x120"
                                    alt="">
                                <div class="text-center">
                                    <h5 class="mb-0 text-24 fw-semibold">Website</h5>
                                    <p class="mb-0">{{ globalSetting('company_domain', 'brand') }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-4 col-sm-6">
                            <div class="support-qr-card">
                                <img class="support-qr"
                                    src="https://api.qrserver.com/v1/create-qr-code/?data={{ globalSetting('247_support', 'base') }}&size=120x120"
                                    alt="">
                                <div class="text-center">
                                    <h5 class="mb-0 text-24 fw-semibold">Support</h5>
                                    <p class="mb-0">{{ globalSetting('247_support', 'base') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-center d-none d-md-flex">
                    <img src="{{ asset('assets/images/support-qr/image.svg') }}" alt="" style="width: 353px">
                </div>
            </div>
        </div>
    </div>
@endsection --}}

@extends('layouts.fullpage')

@section('title', @$data['title'])
@section('content')
    <section>
        <div class="container">
            <div class="row py-5 mt-5">
                <div class="col-lg-12">
                    <h3 class="site-info-title">{{ @$data['title'] }}</h3>
                    <div class="editor-content">
                        {!! globalSetting('247_support', 'base') !!}
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
