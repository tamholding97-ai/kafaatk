@props([
    'label' => '',
    'name' => 'name',
    'type' => 'text',
    'value' => '',
    'placeholder' => 'Enter here',
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'autofocus' => false,
    'autocomplete' => null,
    'class' => '',
    'id' => rand(1, 1000),
    'column' => 'col-lg-4 col-md-6',
    'title' => '',
    'comumnId' => null,
    'small_text' => '',
])

<div id="{{ $comumnId }}" class="{{ $column }}">
    @if (!empty($label))
        <label for="{{ $id }}" class="form-label">{{ _trans('common.' . $label) }}
            @if ($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" value="{{ old($name, $value) }}"
        class="form-control ot-form-control ot-input" placeholder="{{ _trans('common.' . $placeholder) }}"
        {{ $disabled ? 'disabled' : '' }} {{ $readonly ? 'readonly' : '' }} {{ $autofocus ? 'autofocus' : '' }}
        {{ $autocomplete ? 'autocomplete=' . $autocomplete : '' }} {{ $class ? 'class=' . $class : '' }}
        title="{{ $title }}">
    <small>{{ $small_text }}</small>

    @error($name)
        <span class="error text-danger">{{ $message }}</span>
    @enderror
</div>
