@props([
    'label' => 'Status',
    'name' => 'status',
    'value' => '',
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'autofocus' => false,
    'plain' => false,
    'autocomplete' => null,
    'class' => '',
    'id' => rand(1, 1000),
    'column' => 'col-lg-12 col-md-12',
])

@if ($plain)
    <div class="align-self-center">
        <select name="{{ $name }}" id="{{ $id }}"
                class="form-select select2-input ot-input modal_select2 {{ $class }}"
                {{ $disabled ? 'disabled' : '' }} {{ $readonly ? 'readonly' : '' }} {{ $autofocus ? 'autofocus' : '' }}
                {{ $autocomplete ? 'autocomplete=' . $autocomplete : '' }} {{ $class ? 'class=' . $class : '' }}>

            @if ($slot->isNotEmpty())
                {{ $slot }}
            @else
                <option value="">{{ _trans('common.Select Status') }}</option>
                <option {{ request('status', @$value) == 'active' ? 'selected' : '' }} value="active">Active</option>
                <option {{ request('status', @$value) == 'inactive' ? 'selected' : '' }} value="inactive">Inactive
                </option>
            @endif

        </select>
    </div>
@else
    <div class="{{ $column }}">
        @if (!empty($label))
            <label for="{{ $id }}" class="form-label">{{ _trans('common.' . $label) }}
                @if ($required)
                    <span class="text-danger">*</span>
                @endif
            </label>
        @endif

        <select name="{{ $name }}" id="{{ $id }}"
                class="form-select select2-input ot-input modal_select2 {{ $class }}"
                {{ $disabled ? 'disabled' : '' }} {{ $readonly ? 'readonly' : '' }} {{ $autofocus ? 'autofocus' : '' }}
                {{ $autocomplete ? 'autocomplete=' . $autocomplete : '' }} {{ $class ? 'class=' . $class : '' }}>
            <option {{ old('status', @$value) == 'active' ? 'selected' : '' }} value="active">Active</option>
            <option {{ old('status', @$value) == 'inactive' ? 'selected' : '' }} value="inactive">Inactive</option>
        </select>
        @error($name)
        <span class="error text-danger">{{ $message }}</span>
        @enderror
    </div>
@endif
