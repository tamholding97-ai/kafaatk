@props([
    'route' => null,
    'title' => null,
    'slug' => null,
])
@php
    $route = $route ?? route('user.profile', ['id' => request('id'), 'slug' => $slug]);
@endphp

<a class="nav-link d-flex align-items-center gap-2 {{ menu_active_by_url($route) }}" href="{{ $route }}">
    <div class="icon icon-size-20 text-subtitle">
        {{ $slot }}
    </div>
    {{ _trans('common.' . $title) }}
</a>
