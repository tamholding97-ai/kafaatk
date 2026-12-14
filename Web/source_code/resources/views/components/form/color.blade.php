@props([
    'label' => '',
    'name' => 'name',
    'type' => 'text',
    'value' => '',
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'autofocus' => false,
    'autocomplete' => null,
    'id' => rand(1, 1000),
    'column' => 'col-lg-4 col-md-6',
])

<div class="{{ $column }} form-group mb-3">
    <label class="form-label" id="{{ $id }}">{{ _trans('common.' . $label) }}</label>
    <div class="input-box-color-pic position-relative">
        <div class="show-color">
            <div class="colorBox" style="background-color: {{ @$brandings['web_text_primary'] }}">
            </div>
            <div class="changingColor colorValueDisplay">{{ @$brandings['web_text_primary'] }}
            </div>
        </div>
        <input class="preferredHex form-control form-control-color" name="{{ $name }}" id="{{ $id }}"
            value="{{ old($name, $value) }}" id="{{ $id }}" {{ $disabled ? 'disabled' : '' }}
            {{ $readonly ? 'readonly' : '' }} {{ $autofocus ? 'autofocus' : '' }}
            {{ $autocomplete ? 'autocomplete=' . $autocomplete : '' }}>
    </div>
</div>
