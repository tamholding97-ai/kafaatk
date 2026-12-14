@extends('layouts.app')
@section('title', @$title)
@section('content')
    <x-container :title="@$data['title']" buttonTitle="Back" buttonRoute="{{ route('bulletins.index') }}">

        <form method="POST" action="{{ route('bulletins.update', ['id' => $data['bulletin']->id]) }}" class="">
            @csrf
            @method('PUT')
            @include('bulletin::form')
            <x-form.button></x-form.button>
        </form>
    </x-container>
@endsection
@push('script')
    <script>
        const toggleTargetType = (obj) => {
            const value = obj.value;
            if (value === 'department_wise') {
                $('#departmentFields').removeClass('d-none');
                $('#department_id').attr('required', true);
            } else {
                $('#departmentFields').addClass('d-none');
                $('#department_id').removeAttr('required');
            }
        }

        document.addEventListener("DOMContentLoaded", () => {
            const targetSelect = document.getElementById("target_type");
            if (targetSelect) toggleTargetType(targetSelect);
        });
    </script>
@endpush
