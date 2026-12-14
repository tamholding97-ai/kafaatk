@extends('layouts.app')
@section('title', @$title)
@section('content')
    <x-container :title="@$title" buttonTitle="Back" buttonRoute="{{ route('award.index') }}">
        <form action="{{ route('award.store') }}" method="post" enctype="multipart/form-data">
            @csrf
            @include('employeerewards::award.form')
            <x-form.button></x-form.button>
        </form>
    </x-container>

@endsection
