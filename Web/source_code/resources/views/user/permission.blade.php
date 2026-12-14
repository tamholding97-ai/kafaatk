@extends('layouts.app')
@section('title', @$title)
@section('content')
    <x-container :title="@$title" buttonTitle="Back" buttonRoute="{{ route('user.index') }}">
        <form method="POST" action="{{ route('user.permission_update', @$user->id) }}">
            @csrf
            @method('PATCH')

            <div class="permission-data">
                <div class="row g-y-16 g-x-40">
                    <div class="col-xl-2 col-lg-3">
                        @include('user.permissionTab.menu')
                    </div>
                    <div class="col-xl-10 col-lg-9">
                        <div class="permission-data tab-content w-100" id="v-pills-tabContent">
                            @foreach (@$permissions ?? [] as $attribute => $keywords)
                                @include('user.permissionTab.permission', [
                                    'attribute' => $attribute,
                                    'keywords' => $keywords,
                                    'isFirstItem' => $loop->first ? true : false,
                                ])
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-12 text-right mt-3 mb-3 mr-5">
                <div class="form-group d-flex justify-content-end">
                    @if (hasPermission('user_create'))
                        <button type="submit" class="btn-primary-fill">{{ _trans('common.Update Now') }}</button>
                    @endif
                </div>
            </div>
        </form>
    </x-container>
@endsection

@push('script')
    <script>
        function toggleCheckboxes(attributeId) {
            const isChecked = $('#' + attributeId).prop('checked');
            $('.' + attributeId + '-child').prop('checked', isChecked);

            updateParent(attributeId);
        }

        function updateParent(attributeId) {
            const childClass = '.' + attributeId + '-child';

            const total = $(childClass).length;
            const checked = $(childClass + ':checked').length;

            const parent = $('#' + attributeId);

            if (total > 0) {
                parent.prop('checked', total === checked);
            }
        }

        // When any child is changed, update parent
        $(document).on('change', '[class*="-child"]', function() {
            const classes = $(this).attr('class').split(/\s+/);

            classes.forEach(c => {
                if (c.endsWith('-child')) {
                    const parentId = c.replace('-child', '');
                    updateParent(parentId);
                }
            });
        });

        // ✔ FIX for initial load
        $(document).ready(function() {
            $('input.form-check-input[id]').each(function() {
                const id = $(this).attr('id');
                if ($('.' + id + '-child').length > 0) {
                    updateParent(id);
                }
            });
        });
    </script>
@endpush
