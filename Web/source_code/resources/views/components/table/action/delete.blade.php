@props([
    'class' => 'dropdown-item',
    'url' => '',
    'permission' => '',
    'btnIconClass' => 'text-title',
])

@if (hasPermission($permission) || $permission == '')
    <a href="javascript:void(0)" onclick="__globalDelete(`{{ $url }}`)" class="{{ $class }}">
        <x-common.icons name="trash" class="{{ $btnIconClass }}" size="16" stroke-width="1.5" />
        {{ _trans('common.Delete') }}
    </a>
@endif
