{{-- Date Picker --}}
@props([
    'name' => 'dob',
    'placeholder' => 'Select Date',
    'label' => null,
    'value' => now()->format('Y-m-d'),
    'column' => 'col-lg-4 col-md-6',
    'comumnId' => null,
    'required' => false,
])

<div id="{{ $comumnId }}" class="form-group {{ $column }}">
    @if ($label)
        <label for="{{ $name }}" class="form-label">{{ $label }}
            @if ($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif

    <div class="tyne-datepicker-container">
        <input type="text" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $value) }}"
            placeholder="{{ $placeholder }}"
            {{ $attributes->merge(['class' => 'form-control ot-form-control ot-input tyne-datepicker']) }}
            autocomplete="off" @if ($required) required @endif>
        <div class="date-icon position-absolute top-50 translate-middle cursor-pointer">
            <x-common.icons name="calendar" class="text-subtitle" size="20" stroke-width="1.5" />
        </div>
    </div>

    @error($name)
        <span class="text-danger">{{ $message }}</span>
    @enderror
</div>
{{-- / --}}
