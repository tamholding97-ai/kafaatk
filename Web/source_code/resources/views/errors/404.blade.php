@extends('errors.layout')

@section('code', '404')
@section('title', 'Page not found')
@section('message', 'The page you asked for does not exist, or it has moved.')

@section('actions')
    <a class="btn" href="{{ url('/') }}">Go to the home page</a>
@endsection
