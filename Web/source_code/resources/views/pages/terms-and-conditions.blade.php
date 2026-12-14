@extends('layouts.fullpage')

@section('title', @$data['title'])
@section('content')
    <div class="container">
        <div class="row py-5 mt-5">
            <div class="col-lg-12">
                <h3 class="site-info-title">{{ @$data['title'] }}</h3>
                <div class="editor-content">
                    {!! globalSetting('terms_and_conditions', 'base') !!}
                </div>
            </div>
        </div>
    </div>
@endsection
