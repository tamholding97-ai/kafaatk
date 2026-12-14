@props([
    'label' => null,
    'name' => null,
    'placeholder' => null,
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'autofocus' => false,
    'plain' => false,
    'autocomplete' => null,
    'class' => '',
    'id' => rand(1, 1000),
    'column' => 'col-lg-4 col-md-6',
])

@if ($plain)
    <div class="align-self-center">
        <select name="{{ $name }}" id="{{ $id }}" {{ $attributes }}
            class="form-select select2-input ot-input modal_select2 {{ $class }}"
            {{ $disabled ? 'disabled' : '' }} {{ $readonly ? 'readonly' : '' }} {{ $autofocus ? 'autofocus' : '' }}
            {{ $autocomplete ? 'autocomplete=' . $autocomplete : '' }} {{ $class ? 'class=' . $class : '' }}>
            {{ $slot }}
        </select>
    </div>
@else
    <div class="{{ $column }} ">
        @if ($label)
            <label for="{{ $id }}" class="form-label">{{ _trans('common.' . $label) }}
                @if ($required)
                    <span class="text-danger">*</span>
                @endif
            </label>
        @endif
        <select name="{{ $name }}" id="{{ $id }}" {{ $attributes }}
            class="form-select select2-input ot-input modal_select2 {{ $class }}"
            {{ $disabled ? 'disabled' : '' }} {{ $readonly ? 'readonly' : '' }} {{ $autofocus ? 'autofocus' : '' }}
            {{ $autocomplete ? 'autocomplete=' . $autocomplete : '' }} {{ $class ? 'class=' . $class : '' }}>
            {{ $slot }}
        </select>
        @error($name)
            <span class="error text-danger">{{ $message }}</span>
        @enderror
    </div>
@endif
