{{-- Date Picker --}}
@props([
    'name' => 'time',
    'placeholder' => 'Select Time',
    'label' => null,
    'value' => null,
    'column' => 'col-lg-4 col-md-6',
])
@php
    // Use current date as default if no value is provided
    $defaultValue = $value ?? now()->format('H:i');
@endphp
<div class="form-group {{ $column }}">
    @if ($label)
        <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    @endif

    <div class="tyne-timepicker-container position-relative">
        <input type="text" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $defaultValue) }}"
            placeholder="{{ $placeholder }}"
            {{ $attributes->merge(['class' => 'form-control ot-form-control ot-input tyne-timepicker']) }}>
        <div class="date-icon position-absolute top-50 translate-middle cursor-pointer">
            <x-common.icons name="clock" class="text-subtitle" size="20" stroke-width="1.5" />
        </div>
    </div>
    @error($name)
        <span class="text-danger">{{ $message }}</span>
    @enderror
</div>
{{-- / --}}
