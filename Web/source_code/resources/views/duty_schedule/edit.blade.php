@extends('layouts.app')
@section('title', @$title)
@section('content')
    <x-container :title="$title" buttonTitle="Back" buttonRoute="{{ route('dutySchedule.index') }}">
        <form action="{{ route('dutySchedule.update', $dutySchedule->id) }}" method="POST">
            @csrf
            @method('PUT')
            @include('duty_schedule.form')
            <x-form.button></x-form.button>
        </form>
    </x-container>
@endsection

@push('script')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const startTimeInput = document.querySelector('input[name="start_time"]');
            const endTimeInput = document.querySelector('input[name="end_time"]');
            const endOnSameDateSelect = document.querySelector('select[name="end_on_same_date"]');

            function updateEndOnSameDate() {
                const startTime = startTimeInput.value;
                const endTime = endTimeInput.value;

                if (startTime && endTime) {
                    const startMinutes = timeToMinutes(startTime);
                    const endMinutes = timeToMinutes(endTime);

                    if (endMinutes <= startMinutes) {
                        endOnSameDateSelect.value = '0';
                        $(endOnSameDateSelect).trigger('change');
                    } else {
                        endOnSameDateSelect.value = '1';
                        $(endOnSameDateSelect).trigger('change');
                    }
                }
            }

            function timeToMinutes(timeString) {
                const [hours, minutes] = timeString.split(':').map(Number);
                return hours * 60 + minutes;
            }

            const events = ['input', 'change', 'keyup', 'paste', 'focus'];
            events.forEach(event => {
                startTimeInput.addEventListener(event, updateEndOnSameDate);
                endTimeInput.addEventListener(event, updateEndOnSameDate);
            });

            updateEndOnSameDate();
        });
    </script>
@endpush
