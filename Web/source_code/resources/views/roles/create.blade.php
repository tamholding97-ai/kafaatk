@extends('layouts.app')
@section('title', @$title)
@section('content')
    <x-container :title="@$title" buttonTitle="Back" buttonRoute="{{ route('roles.index') }}">
        <form action="{{ route('roles.store') }}" method="post">
            @csrf
            @include('roles.form')
            <x-form.button></x-form.button>
        </form>
    </x-container>
@endsection
@push('script')
    <script src="{{ asset('assets/js/roles.js') }}"></script>

    <script>
        function toggleCheckboxes(attributeId) {
            const isChecked = $('#' + attributeId).prop('checked');
            $('.' + attributeId + '-child').prop('checked', isChecked);
        }
    </script>
@endpush
