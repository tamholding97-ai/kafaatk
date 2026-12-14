@extends('errors.layout')

@section('code', '403')
@section('title', 'You do not have access to this')
@section('message', 'Your account does not have permission for this page. If you think it should, ask your administrator.')

@section('actions')
    <a class="btn" href="{{ url('/') }}">Go back</a>
@endsection
