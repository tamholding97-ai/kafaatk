@props([
    'title' => 'Submit Now',
    'type' => 'submit',
    'id' => 'submitButton',
    'class' => 'form-group d-flex justify-content-end mt-3',
])

<div class="{{ $class }} gap-3">

    @if (request()->has('id'))
        <a class="btn-danger-outline" href="{{ url()->current() }}">{{ _trans('common.Cancel') }}</a>
    @endif

    <button type="{{ $type }}" id="{{ $id }}"
        class="btn-primary-fill">{{ _trans('common.' . $title) }}</button>
</div>
