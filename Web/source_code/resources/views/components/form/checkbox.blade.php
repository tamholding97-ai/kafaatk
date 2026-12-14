@props(['name', 'label' => '', 'value' => 1, 'checked' => false, 'column' => 'col-12'])

@php
    $isChecked = old($name, $checked) || (isset($attributes['value']) && $attributes['value'] == 1);
@endphp

<div class="{{ $column }}">
    <div class="check-box">
        <div class="form-check">
            <input class="form-check-input role-child rounded-pill" type="checkbox" id="{{ $name }}"
                name="{{ $name }}" value="{{ $value }}" {{ $isChecked ? 'checked' : '' }}
                {{ $attributes->merge(['class' => 'form-check-input role-child rounded-pill']) }}>
            <label class="form-check-label cursor-pointer text-title fw-medium" for="{{ $name }}">
                <i class="bi bi-check2-square text-info"></i>
                {{ $label }}
            </label>
        </div>
    </div>
</div>
