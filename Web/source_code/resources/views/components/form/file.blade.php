@props([
    'label' => 'label',
    'name' => 'name',
    'value' => '',
    'placeholder' => 'Browse',
    'placeholderId' => '',
    'required' => false,
    'class' => '',
    'id' => 20,
    'column' => '',
    'image_preview' => true,
])

<div class="{{ $column }}">
    <label for="{{ $id }}" class="form-label">{{ _trans('common.' . $label) }}
        @if ($required)
            <span class="text-danger">*</span>
        @endif
    </label>
    <div class="ot-fileUploader left-side">
        @if ($image_preview)
            <img src="{{ !empty($value) ? $value : asset('assets/images/blank_small.png') }}" width="30" height="30"
                class="me-1 radius-20" alt="">
        @endif
        <input class="form-control ignore" type="text" placeholder="{{ _trans('common.' . $label) }}" name=""
            readonly="" id="placeholder{{ $id }}">
        <button class="primary-btn-small-input p-0" type="button">
            <label class="btn-primary-outline file-uploader text-primary no-hover-effect" for="fileBrouse{{ $id }}">
                {{ _trans('common.Browse') }}
            </label>
            <input type="file" class="d-none form-control" name="{{ $name }}" value="{{ $value }}"
                {{ $attributes }} id="fileBrouse{{ $id }}">
        </button>
    </div>

    @error($name)
        <span class="error text-danger">{{ $message }}</span>
    @enderror
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const fileInput = document.getElementById('fileBrouse{{ $id }}');
        const placeholder = document.getElementById('placeholder{{ $id }}');
        @if ($image_preview)
            const imagePreview = document.querySelector('#fileBrouse{{ $id }}').closest(
                '.ot-fileUploader').querySelector('img');
        @endif

        if (fileInput) {
            fileInput.addEventListener('change', function(e) {
                const file = e.target.files[0];

                if (file) {
                    // Update placeholder text with filename
                    if (placeholder) {
                        placeholder.value = file.name;
                    }

                    @if ($image_preview)
                        // Update image preview if it's an image file
                        if (file.type.startsWith('image/')) {
                            const reader = new FileReader();
                            reader.onload = function(event) {
                                if (imagePreview) {
                                    imagePreview.src = event.target.result;
                                }
                            };
                            reader.readAsDataURL(file);
                        }
                    @endif
                }
            });
        }
    });
</script>
