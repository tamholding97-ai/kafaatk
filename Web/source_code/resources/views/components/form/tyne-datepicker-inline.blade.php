@props([
    'name' => 'dob',
    'class' => '',
    'placeholder' => '_trans("common.Select Date")',
    'label' => null,
    'value' => null,
    'highlightedDates' => [],
    'weekendDates' => [],
    'title' => 'Calendar',
])

@php
    $highlightedDatesJson = collect($highlightedDates)
        ->map(fn($d) => \Carbon\Carbon::parse($d)->format('d-m-Y'))
        ->values()
        ->toJson();
    $weekendDatesJson = collect($weekendDates)
        ->map(fn($d) => \Carbon\Carbon::parse($d)->format('d-m-Y'))
        ->values()
        ->toJson();
    $displayValue = $value ?: '';

@endphp

<div class="form-group">
    @if ($label)
        <label for="{{ $name }}" class="card-title d-flex align-items-center gap-10">{{ $label }}</label>
    @endif

    <div class="tyne-datepicker-container">
        <div class="tyne-datepicker-inline {{ $class }}" id="datepicker-{{ $name }}"
            name="{{ $name }}" data-date="{{ $displayValue }}" data-placeholder="{{ $placeholder }}"
            data-highlighted-dates='{{ $highlightedDatesJson }}' data-weekend-dates='{{ $weekendDatesJson }}'
            data-title="{{ $title }}" {{ $attributes }}>
        </div>
        @error($name)
            <span class="text-danger">{{ $message }}</span>
        @enderror
    </div>
</div>
