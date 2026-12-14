@props(['value', 'type' => 'addon', 'options' => null])

@push('css')
    <link rel="stylesheet" href="{{ asset('assets/plugins/color_picker/spectrum.css') }}">
@endpush

<div class="{{ $value->input_info['column'] }} mb-3">
    @if ($value->input_info['type'] == 'file')
        <x-form.file column="col-md-12" label="{{ $value->input_info['label'] }}" name="{{ $value->key . '[value]' }}"
            id="{{ $value->key }}" value="{{ globalSetting($value->key, $type) ?? '' }}"
            :image_preview="false"></x-form.file>

        @if (@$value?->value)
            <div class="d-flex align-items-center gap-2 my-2">
                <a class="text-sm text-primary fw-semibold" href="{{ globalSetting($value->key, $type) }}"
                    target="_blank">File Link</a><x-common.icons name="external-link" class="text-primary"
                    size="14" stroke-width="1.5" />
            </div>
        @endif
    @elseif ($value->input_info['type'] == 'image')
        <x-form.file column="col-md-12" label="{{ $value->input_info['label'] }}" name="{{ $value->key . '[value]' }}"
            id="{{ $value->key }}" value="{{ globalSetting($value->key, $type) ?? '' }}"></x-form.file>
    @elseif ($value->input_info['type'] == 'select')
        <x-form.select column="col-md-12" label="{{ $value->input_info['label'] }}"
            name="{{ $value->key . '[value]' }}" id="{{ $value->key }}">

            @foreach ($options ?? ($value->input_info['options'] ?? []) as $key => $option)
                <option value="{{ $key }}" @selected(old($value->key . '.value', $value->value ?? '') == $key)>{{ $option }}</option>
            @endforeach
        </x-form.select>
    @elseif ($value->input_info['type'] == 'color')
        <x-form.color column="col-md-12" name="{{ $value->key . '[value]' }}"
            label="{{ $value->input_info['label'] }}"
            value="{{ old($value->key . '.value', $value->value ?? '') }}"></x-form.color>
    @elseif ($value->input_info['type'] == 'editor')
        <x-form.editor name="{{ $value->key . '[value]' }}" id="{{ $value->key . '[value]' }}"
            label="{{ $value->input_info['label'] }}" :value="old($value->key . '.value', $value->value ?? '')" />
    @elseif ($value->input_info['type'] == 'select_switcher')
        <div class="col-md-12">
            <div class="d-flex align-items-center gap-40 justify-content-between max-w-400">
                <label class="form-label mb-0 fw-semibold">
                    {{ $value->input_info['label'] }}
                </label>
                <div class="radio-button-group">
                    <div data-toggle="buttons" class="btn-group btn-group-toggle">
                        @php
                            $currentValue = old($value->key . '.value', $value->value ?? '');
                            $options = $value['input_info']['options'] ?? ['1' => 'Enable', '0' => 'Disable'];
                        @endphp

                        @foreach ($options as $key => $option)
                            <label @class([
                                'btn border radio-checkbox-switch fw-semibold text-14',
                                'disable-style' => $key == 0,
                                'radio-active' => (string) $currentValue === (string) $key,
                            ])>
                                <input class="d-none" type="radio" name="{{ $value->key . '[value]' }}"
                                    id="{{ $value->key }}-{{ $key }}" value="{{ $key }}"
                                    {{ (string) $currentValue === (string) $key ? 'checked' : '' }}>
                                <span>{{ $option }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @else
        @php
            $oldValue = old($value->key . '.value', $value->value);
            if (config('app.app_demo') && $oldValue) {
                $oldValue = bcrypt($oldValue);
            }
        @endphp

        <x-form.input column="col-md-12" placeholder="{{ $value->input_info['placeholder'] }}"
            label="{{ $value->input_info['label'] }}" name="{{ $value->key . '[value]' }}" id="{{ $value->key }}"
            value="{{ $oldValue }}"></x-form.input>
    @endif
    <small class="text-sm text-subtitle">{{ @$value?->input_info['doc_text'] }}</small>
    @if (@$value?->input_info['doc_link'])
        <a class="text-sm text-primary fw-semibold" href="{{ $value->input_info['doc_link'] }}" target="_blank">Link
            <x-common.icons name="export" class="" size="12" stroke-width="2" /></a>
    @endif


    <div>
        @error($value->key . '.value')
            <span class="error text-danger mt-1">{{ $message }}</span>
        @enderror
    </div>
    <input type="hidden" name='{{ $value->key . '[key]' }}' value="{{ $value->key ?? '' }}">
    <input type="hidden" name='{{ $value->key . '[old_value]' }}' value="{{ $value->value ?? '' }}">
    <input type="hidden" name='{{ $value->key . '[validation]' }}'
        value="{{ $value->input_info['validation'] ?? '' }}">
    <input type="hidden" name='{{ $value->key . '[type]' }}' value="{{ $value->input_info['type'] ?? '' }}">
</div>

@push('script')
    {{-- Switcher --}}
    <script>
        $(".radio-checkbox-switch").on("click", function() {
            $(this).next().removeClass("radio-active");
            $(this).prev().removeClass("radio-active");
            $(this).addClass("radio-active");
        });
    </script>

    {{-- Color Picker  --}}
    <script src="{{ asset('assets/plugins/') }}/color_picker/spectrum.js"></script>
    <script>
        $(".preferredHex").spectrum({
            preferredFormat: "hex",
            showInput: true,
            showPalette: false,
        });


        $(document).ready(function() {
            $(".preferredHex").on('change', function() {
                var colorVal = $(this).val();
                var parentBox = $(this).closest('.input-box-color-pic');
                var colorDisplay = parentBox.find('.colorValueDisplay');
                var colorBox = parentBox.find('.colorBox');

                colorDisplay.css('color', colorVal).text(colorVal);
                colorBox.css('background-color', colorVal);
            });
        });
    </script>
@endpush
