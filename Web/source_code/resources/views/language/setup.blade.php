@extends('layouts.app')
@section('title', @$title)
@section('content')
    <x-container :title="@$title" buttonTitle="Back" buttonRoute="{{ route('language.index') }}">
        <x-table :bulkAction="false" :paginationSize="false" :exportOption="false">

            <div class="filter-text-type">
                <div class="filter-text-type-item">
                    @foreach ($search_data as $data)
                        <a class="filter-text-type-item-link {{ isset($current_filter) && $current_filter == $data ? 'active' : '' }}"
                            href="{{ route('language.setup', ['language' => $language->id, 'filter' => $data]) }}">
                            {{ ucfirst($data) }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div id="translate_form" class="mt-3">
                @if (isset($languages) && !empty($languages))
                    @include('language.translate_modal', [
                        'languages' => $languages,
                        'language' => $language,
                        'translatable_file_name' => $translatable_file_name,
                    ])
                @endif
            </div>

        </x-table>
    </x-container>
@endsection
@push('script')
    <script>
        $(document).ready(function() {
            $(document).on('blur', '.translation-input', function() {
                var $input = $(this);
                var value = $input.val();
                var key = $input.data('key');
                var subKey = $input.data('sub-key');
                var subSubKey = $input.data('sub-sub-key');

                var translationData = {};

                if (subSubKey) {
                    translationData[key] = {};
                    translationData[key][subKey] = {};
                    translationData[key][subKey][subSubKey] = value;
                } else if (subKey) {
                    translationData[key] = {};
                    translationData[key][subKey] = value;
                } else {
                    translationData[key] = value;
                }

                $.ajax({
                    url: '{{ route('language.updateSingleTerm') }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        id: '{{ $language->id }}',
                        translatable_file_name: '{{ $translatable_file_name }}',
                        key: translationData
                    },
                    success: function(response) {
                        if (response.success) {
                            $input.val(value);
                        } else {
                            alert(response.message);
                        }
                    },
                    error: function(xhr) {
                        alert('An error occurred while updating the translation');
                    }
                });
            });
        });
    </script>
@endpush
