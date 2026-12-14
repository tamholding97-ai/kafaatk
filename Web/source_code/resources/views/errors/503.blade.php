@extends('errors.layout')

@section('code', '503')
@section('title', 'Down for maintenance')
@section('message', 'We are making a short change and will be back in a few minutes.')

@section('actions')
    <a class="btn" href="{{ url('/') }}">Retry</a>
@endsection
