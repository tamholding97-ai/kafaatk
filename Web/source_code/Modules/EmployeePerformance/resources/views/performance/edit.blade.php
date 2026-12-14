@extends('layouts.app')
@section('title', @$title)

@section('content')
    <x-container :title="@$title" buttonTitle="Back" buttonRoute="{{ route('employee-performance.index') }}">
        <form action="{{ route('employee-performance.update', $performance->id) }}" method="post">
            @csrf
            @method('PUT')
            @include('employeeperformance::performance.form')

            <div class="row">
                <div class="col-lg-12">
                    <x-form.button></x-form.button>
                </div>
            </div>
        </form>
    </x-container>
@endsection
