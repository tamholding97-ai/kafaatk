@props([
    'title' => 'Action',
    'route' => null,
    'icon' => 'edit',
    'permission' => '',
    'module' => '',
])


@if ((hasPermission($permission) || $permission == '') && (isModuleActive($module) || $module == ''))
    @php
        $url = '#';
        if ($route) {
            if (is_array($route)) {
                $url = route($route[0], $route[1] ?? null);
            } else {
                $url = route($route);
            }
        }
    @endphp

    <a href="{{ $url }}" class="dropdown-item profile">
        <x-common.icons :name="$icon" class="text-title" size="16" stroke-width="1.5" />
        {{ _trans('common.' . $title) }}
    </a>
@endif
