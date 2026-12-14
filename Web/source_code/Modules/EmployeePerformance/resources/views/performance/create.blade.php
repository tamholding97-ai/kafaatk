@extends('layouts.app')
@section('title', @$title)

@section('content')
    <x-container :title="@$title" buttonTitle="Back" buttonRoute="{{ route('employee-performance.index') }}" class="mb-0">
        <form action="{{ route('employee-performance.store') }}" method="post" class="row">
            @csrf
            @include('employeeperformance::performance.form')
            <x-form.button></x-form.button>
        </form>
    </x-container>
@endsection
