@extends('errors.layout')

@section('code', '419')
@section('title', 'Your session expired')
@section('message', 'You were away long enough that we signed you out, for safety. Sign in again to carry on.')

@section('actions')
    <a class="btn" href="{{ url('/') }}">Sign in again</a>
@endsection
