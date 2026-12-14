@props([
    'label' => '',
    'name' => 'name',
    'type' => 'text',
    'value' => '',
    'placeholder' => '',
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'autofocus' => false,
    'autocomplete' => null,
    'class' => '',
    'id' => rand(1, 1000),
    'column' => 'col-lg-12 col-md-12',
    'rows' => 5,
])

<div class="{{ $column }}">
    @if ($label)
        <label for="{{ $id }}" class="form-label">{{ _trans('common.' . $label) }}
            @if ($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif
    <textarea name="{{ $name }}" id="{{ $id }}" class="form-control {{ $class }}"
        placeholder="{{ $placeholder }}" {{ $disabled ? 'disabled' : '' }} {{ $readonly ? 'readonly' : '' }}
        {{ $autofocus ? 'autofocus' : '' }} {{ $autocomplete ? 'autocomplete=' . $autocomplete : '' }}
        rows="{{ $rows }}">{{ old($name, $value) }}</textarea>

    @error($name)
        <span class="error text-danger">{{ $message }}</span>
    @enderror
</div>
