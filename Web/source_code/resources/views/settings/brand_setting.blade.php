@extends('layouts.app')
@section('title', @$title)

@push('css')
    <link rel="stylesheet" href="{{ asset('assets/plugins/color_picker/spectrum.css') }}">
@endpush

@section('content')

    <div class="row g-y-20 mb-24 justify-content-center">

        {{-- Web Branding --}}
        <div class="col-lg-6">
            <form action="{{ route('manage.brandSetting.update') }}" method="POST" enctype="multipart/form-data"
                class="h-calc">
                @csrf
                <input type="hidden" name="is_web" value="1">
                <div class="ot-card h-calc">
                    <div class="row g-y-40">
                        <div class="col-lg-12">
                            <h3 class="card-title py-20">{{ _trans('common.Web Branding') }}</h3>

                            <div class="row">
                                @foreach ($brand_fields['web']['other_fields'] as $value)
                                    <x-form.dynamic-input :value="$value" type="brand" :options="$value->key == 'web_font_family' ? $fontFamilies : null" />
                                @endforeach
                            </div>
                        </div>

                        {{-- Color Setting --}}
                        <div class="col-lg-12">
                            <h3 class="card-title py-20">{{ _trans('common.Web Color Setting') }}</h3>
                            <div class="row">
                                @foreach ($brand_fields['web']['colors'] as $value)
                                    <x-form.dynamic-input :value="$value" type="brand" />
                                @endforeach
                            </div>
                        </div>
                        <hr>


                        <div>
                            @if (hasPermission('branding_settings_update'))
                                <div class="d-flex justify-content-end">
                                    <button class="btn-primary-fill mr-2">
                                        {{ _trans('common.Update Web Branding') }}
                                    </button>
                                </div>
                            @endif
                        </div>

                    </div>
                </div>
            </form>
        </div>
        {{-- /End of Web Branding --}}


        {{-- App Branding --}}
        <div class="col-lg-6 d-none">
            <form action="" method="POST" enctype="multipart/form-data" class="h-calc">
                @csrf
                <div class="ot-card h-calc">
                    <div class="row g-y-20">
                        <div class="col-lg-12">
                            <h3 class="card-title mb-0">{{ _trans('common.App Branding') }}</h3>
                        </div>

                        {{-- App Name --}}
                        <div class="col-lg-12">
                            <label class="form-label">{{ _trans('common.App Name') }}</label>
                            <input type="text" class="form-control ot-form-control ot-input" name="app_name"
                                value="{{ @$brandings['app_name'] }}">
                        </div>

                        {{-- Font Family --}}
                        <div class="col-lg-6">
                            <div class="div">
                                <label class="form-label">
                                    {{ _trans('common.Font Family') }}

                                </label>
                                <select name="font_family" id="" class="select2 w-100">
                                    @foreach ($fontFamilies ?? [] as $font)
                                        <option {{ @$brandings['font_family'] == $font ? 'selected' : '' }}
                                            value="{{ $font }}">
                                            {{ $font }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            @if (!@globalSetting('google_font_app_key', 'integration'))
                                <span class="text-danger text-12">
                                    {{ _trans('common.Google Font API is not set up. Please') }}
                                    {{ _trans('common.click here to set it up') }}
                                </span>
                            @endif
                        </div>
                        {{-- Logo --}}
                        <div class="col-lg-6">
                            <x-form.file label="Logo" name="logo" accept="image/*"></x-form.file>
                        </div>


                        {{-- Color Setting --}}
                        <div class="col-lg-12">
                            <h3 class="card-title mb-0 pt-20">{{ _trans('common.App Color Setting') }}</h3>
                        </div>
                        <hr>
                        <!-- Primary Color -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Primary Color') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox" style="background-color: {{ @$brandings['primaryColor'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['primaryColor'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="primaryColor"
                                        value="{{ @$brandings['primaryColor'] }}">
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Primary Light Color') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox" style="background-color: {{ @$brandings['primaryLight'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['primaryLight'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="primaryLight"
                                        value="{{ @$brandings['primaryLight'] }}">
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Primary Dark Color') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox" style="background-color: {{ @$brandings['primaryDark'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['primaryDark'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="primaryDark"
                                        value="{{ @$brandings['primaryDark'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Card Background Default -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Card Background Default') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['cardBackgroundDefault'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">
                                            {{ @$brandings['cardBackgroundDefault'] }}</div>
                                    </div>
                                    <input class="preferredHex form-control" name="cardBackgroundDefault"
                                        value="{{ @$brandings['cardBackgroundDefault'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Card Background Subdued -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Card Background Subdued') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['cardBackgroundSubdued'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">
                                            {{ @$brandings['cardBackgroundSubdued'] }}</div>
                                    </div>
                                    <input class="preferredHex form-control" name="cardBackgroundSubdued"
                                        value="{{ @$brandings['cardBackgroundSubdued'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Text Primary -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Text Primary') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox" style="background-color: {{ @$brandings['textPrimary'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['textPrimary'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="textPrimary"
                                        value="{{ @$brandings['textPrimary'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Text Secondary -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Text Secondary') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['textSecondary'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['textSecondary'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="textSecondary"
                                        value="{{ @$brandings['textSecondary'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Text Tertiary -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Text Tertiary') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['textTertiary'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['textTertiary'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="textTertiary"
                                        value="{{ @$brandings['textTertiary'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Text Hint -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Text Hint') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox" style="background-color: {{ @$brandings['textHint'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['textHint'] }}</div>
                                    </div>
                                    <input class="preferredHex form-control" name="textHint"
                                        value="{{ @$brandings['textHint'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Text Disabled -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Text Disabled') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['textDisabled'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['textDisabled'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="textDisabled"
                                        value="{{ @$brandings['textDisabled'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Text Inverse Primary -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Text Inverse Primary') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['textInversePrimary'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">
                                            {{ @$brandings['textInversePrimary'] }}</div>
                                    </div>
                                    <input class="preferredHex form-control" name="textInversePrimary"
                                        value="{{ @$brandings['textInversePrimary'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Text Inverse Secondary -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Text Inverse Secondary') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['textInverseSecondary'] }}"></div>
                                        <div class="changingColor colorValueDisplay">
                                            {{ @$brandings['textInverseSecondary'] }}</div>
                                    </div>
                                    <input class="preferredHex form-control" name="textInverseSecondary"
                                        value="{{ @$brandings['textInverseSecondary'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Text Inverse Tertiary -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Text Inverse Tertiary') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['textInverseTertiary'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">
                                            {{ @$brandings['textInverseTertiary'] }}</div>
                                    </div>
                                    <input class="preferredHex form-control" name="textInverseTertiary"
                                        value="{{ @$brandings['textInverseTertiary'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Brand Text Link -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Brand Text Link') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['brandTextLink'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['brandTextLink'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="brandTextLink"
                                        value="{{ @$brandings['brandTextLink'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Icon Primary -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Icon Primary') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox" style="background-color: {{ @$brandings['iconPrimary'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['iconPrimary'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="iconPrimary"
                                        value="{{ @$brandings['iconPrimary'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Icon Secondary -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Icon Secondary') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['iconSecondary'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['iconSecondary'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="iconSecondary"
                                        value="{{ @$brandings['iconSecondary'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Icon Disabled -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Icon Disabled') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['iconDisabled'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['iconDisabled'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="iconDisabled"
                                        value="{{ @$brandings['iconDisabled'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Icon Inverse -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Icon Inverse') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox" style="background-color: {{ @$brandings['iconInverse'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['iconInverse'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="iconInverse"
                                        value="{{ @$brandings['iconInverse'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Icon Accent -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Icon Accent') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox" style="background-color: {{ @$brandings['iconAccent'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['iconAccent'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="iconAccent"
                                        value="{{ @$brandings['iconAccent'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Icon Navigation Bar -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Icon Navigation Bar') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['iconNavigationBar'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">
                                            {{ @$brandings['iconNavigationBar'] }}</div>
                                    </div>
                                    <input class="preferredHex form-control" name="iconNavigationBar"
                                        value="{{ @$brandings['iconNavigationBar'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Icon Accent Inactive -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Icon Accent Inactive') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['iconAccentInactive'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">
                                            {{ @$brandings['iconAccentInactive'] }}</div>
                                    </div>
                                    <input class="preferredHex form-control" name="iconAccentInactive"
                                        value="{{ @$brandings['iconAccentInactive'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Divider Primary -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Divider Primary') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['dividerPrimary'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['dividerPrimary'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="dividerPrimary"
                                        value="{{ @$brandings['dividerPrimary'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Divider Inverse -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Divider Inverse') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['dividerInverse'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['dividerInverse'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="dividerInverse"
                                        value="{{ @$brandings['dividerInverse'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Button Default -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Button Default') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['buttonDefault'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['buttonDefault'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="buttonDefault"
                                        value="{{ @$brandings['buttonDefault'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Button Secondary -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Button Secondary') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['buttonSecondary'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['buttonSecondary'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="buttonSecondary"
                                        value="{{ @$brandings['buttonSecondary'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Button Inverse -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Button Inverse') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['buttonInverse'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['buttonInverse'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="buttonInverse"
                                        value="{{ @$brandings['buttonInverse'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Button Disabled -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Button Disabled') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['buttonDisabled'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['buttonDisabled'] }}
                                        </div>
                                    </div>
                                    <input class="preferredHex form-control" name="buttonDisabled"
                                        value="{{ @$brandings['buttonDisabled'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Container -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Container') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox" style="background-color: {{ @$brandings['container'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">{{ @$brandings['container'] }}</div>
                                    </div>
                                    <input class="preferredHex form-control" name="container"
                                        value="{{ @$brandings['container'] }}">
                                </div>
                            </div>
                        </div>

                        <!-- Container Secondary -->
                        <div class="col-lg-4 col-md-6">
                            <div class="col-md-12 form-group mb-3">
                                <label class="form-label">{{ _trans('common.Container Secondary') }}</label>
                                <div class="input-box-color-pic position-relative">
                                    <div class="show-color">
                                        <div class="colorBox"
                                            style="background-color: {{ @$brandings['containerSecondary'] }}">
                                        </div>
                                        <div class="changingColor colorValueDisplay">
                                            {{ @$brandings['containerSecondary'] }}</div>
                                    </div>
                                    <input class="preferredHex form-control" name="containerSecondary"
                                        value="{{ @$brandings['containerSecondary'] }}">
                                </div>
                            </div>
                        </div>


                        <div>
                            @if (hasPermission('branding_settings_update'))
                                <div class="d-flex justify-content-end">
                                    <button class="btn-primary-fill mr-2">
                                        {{ _trans('common.Update App Branding') }}
                                    </button>
                                </div>
                            @endif
                        </div>

                    </div>
                </div>

            </form>
        </div>
        {{-- / End of App Branding --}}

    </div>

    @csrf
@endsection

@push('script')
    {{--  Color Picker --}}
    <script src="{{ asset('assets/plugins/color_picker/spectrum.js') }}"></script>
    <script>
        $(".preferredHex").spectrum({
            preferredFormat: "hex",
            showInput: true,
            showPalette: false,
        });


        $(document).ready(function() {
            $(".preferredHex").on('change', function() {
                let colorVal = $(this).val();
                let parentBox = $(this).closest('.input-box-color-pic');
                let colorDisplay = parentBox.find('.colorValueDisplay');
                let colorBox = parentBox.find('.colorBox');

                colorDisplay.css('color', colorVal).text(colorVal);
                colorBox.css('background-color', colorVal);
            });
        });
    </script>
@endpush
