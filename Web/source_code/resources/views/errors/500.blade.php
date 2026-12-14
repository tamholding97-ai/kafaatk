@extends('errors.layout')

@section('code', '500')
@section('title', 'Something went wrong on our side')
@section('message', 'This is our fault, not yours. The error has been logged and we are looking at it. Your data is safe.')

@section('actions')
    <a class="btn" href="{{ url('/') }}">Try again</a>
@endsection
