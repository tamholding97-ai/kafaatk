@extends('layouts.app')
@section('title', @$title)
@section('content')
    <x-container :title="@$title" class="mb-3" buttonTitle="Back" buttonRoute="{{ route('roles.index') }}">
        <form action="{{ route('roles.update', $role->id) }}" method="post">
            @csrf
            @method('PATCH')
            @include('roles.form')

            <div class="d-flex justify-content-end align-items-center gap-10">
                <div class="wrapper d-flex gap-10 align-items-center">
                    <span>{{ _trans('common.Apply Permissions To Users') }}</span>
                    <label class="switch">
                        <input type="checkbox" class="" data-name="" data-id="apply_to_users"
                               name="apply_to_users" value="1">
                        <span class="slider round"></span>
                    </label>
                </div>
                <x-form.button class=""></x-form.button>
            </div>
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
