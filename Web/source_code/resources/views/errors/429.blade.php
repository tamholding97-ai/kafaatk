@extends('errors.layout')

@section('code', '429')
@section('title', 'Too many requests')
@section('message', 'You have tried that a few too many times. Wait a minute and try again.')

@section('actions')
    <a class="btn" href="{{ url('/') }}">Go back</a>
@endsection
