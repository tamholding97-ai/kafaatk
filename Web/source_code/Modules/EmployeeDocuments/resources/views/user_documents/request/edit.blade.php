@extends('layouts.app')
@section('title', @$data['title'])
@section('content')
    <x-container :title="$data['title']" buttonTitle="Back" buttonRoute="{{ route('document-request.index') }}">
        <form action="{{ route('document-request.update', $data['edit']->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('employeedocuments::user_documents.request.form')
            <x-form.button></x-form.button>
        </form>
    </x-container>
@endsection
@push('script')
    <script>
        function toggleEditorReadonly() {
            const documentTypeId = $('#document_type').val();
            const quill = window['quill_quill-editor-description'];

            if (quill) {
                if (documentTypeId) {
                    // Disable editor when document type is selected
                    quill.enable(false);
                } else {
                    // Enable editor when no document type is selected
                    quill.enable(true);
                }
            }
        }

        function updateContent() {
            let documentTypeId = $('#document_type').val();

            if (!documentTypeId) {
                toggleEditorReadonly();
                return;
            }

            $.ajax({
                url: '{{ route('document-request.get-template') }}',
                method: 'POST',
                data: {
                    document_type_id: documentTypeId,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.status === 'success' && response.request_template) {
                        const quill = window['quill_quill-editor-description'];
                        if (quill) {
                            const delta = quill.clipboard.convert(response.request_template);
                            quill.setContents(delta);
                            const hiddenInput = document.getElementById(
                                'quill-editor-area-request_description');
                            if (hiddenInput) {
                                hiddenInput.value = quill.root.innerHTML;
                            }
                            // Disable editor after loading template
                            quill.enable(false);
                        } else {
                            console.error('Quill editor not initialized for description');
                        }
                    }
                },
                error: function(xhr) {
                    console.error('Template fetch failed:', xhr);
                }
            });
        }

        // Listen for document type changes
        $(document).ready(function() {
            $('#document_type').on('change', function() {
                toggleEditorReadonly();
            });

            // Check initial state and load template if document type is pre-selected
            setTimeout(function() {
                const documentTypeId = $('#document_type').val();
                if (documentTypeId) {
                    updateContent();
                } else {
                    toggleEditorReadonly();
                }
            }, 500);
        });
    </script>
@endpush
