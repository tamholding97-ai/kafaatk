@props([
    'name' => '',
    'id' => 'quill-editor-' . Str::slug($name),
    'value' => '',
    'label' => null,
    'required' => false,
    'class' => 'quill-editor min-height-100',
    'height' => '200px',
])

@php
    $inputId = 'quill-editor-area-' . $name;
@endphp

<div {{ $attributes->merge(['class' => 'form-group mb-4']) }}>
    @if ($label)
        <label for="{{ $id }}" class="form-label">{{ $label }} @if ($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif

    <div id="{{ $id }}" class="quill-editor" style="height: {{ $height }};"></div>
    <input type="hidden" name="{{ $name }}" id="{{ $inputId }}" value="{{ old($name, $value) }}"
        {{ $attributes->get('required') ? 'required' : '' }}>

    @error($name)
    <span class="text-danger">{{ $message }}</span>
    @enderror

    @once
        @push('script')
            <script>
                document.addEventListener("DOMContentLoaded", function () {
                    const editors = document.querySelectorAll(".quill-editor");
                    editors.forEach(editorEl => {
                        const hiddenInput = document.getElementById("quill-editor-area-" + editorEl.id.replace(
                            'quill-editor-', ''));
                        const quill = new Quill(editorEl, {
                            theme: 'snow',
                            modules: {
                                toolbar: [
                                    [{
                                        header: [1, 2, 3, false]
                                    }],
                                    ['bold', 'italic', 'underline', 'strike'],
                                    [{
                                        list: 'ordered'
                                    }, {
                                        list: 'bullet'
                                    }],
                                    [{
                                        color: []
                                    }, {
                                        background: []
                                    }],
                                    [{
                                        align: []
                                    }],
                                    ['link', 'image']
                                ]
                            }
                        });

                        window['quill_' + editorEl.id] = quill;

                        if (hiddenInput.value.trim()) {
                            quill.clipboard.dangerouslyPasteHTML(hiddenInput.value);
                        }

                        quill.on('text-change', function () {
                            hiddenInput.value = quill.root.innerHTML;
                        });

                        quill.on('text-change', function () {
                            hiddenInput.value = quill.root.innerHTML;
                        });
                    });
                });
            </script>
        @endpush
    @endonce
</div>
