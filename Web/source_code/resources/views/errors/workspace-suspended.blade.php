@extends('errors.layout')

@section('code', '402')
@section('title', 'This workspace is suspended')

@section('message')
    <strong>{{ $workspace }}</strong> is locked because its subscription is not active.
    <br><br>
    Nothing has been deleted &mdash; every record is still here and returns the moment
    the account is settled. Please contact your administrator.
@endsection

@section('actions')
    <a class="btn ghost" href="https://{{ $rootDomain }}">{{ config('app.name') }}</a>
@endsection
