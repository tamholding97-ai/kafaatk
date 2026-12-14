@extends('layouts.app')
@section('title', @$title)
@section('content')
    <x-container :title="@$title" buttonTitle="Back" buttonRoute="{{ route('award.index') }}">
        <form action="{{ route('award.update', $award->id) }}" method="post" enctype="multipart/form-data">
            @csrf
            @method('put')
            @include('employeerewards::award.form')
            <x-form.button></x-form.button>
        </form>
    </x-container>

@endsection
