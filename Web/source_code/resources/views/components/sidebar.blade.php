<ul class="sidebar-dropdown-menu parent-menu-list">
    @foreach ($menus ?? [] as $group)
        {{-- Group Divider --}}
        @if (isset($group['group']) && $group['group'] != 'common' && count($group['items']) > 0)
            <span class="menu-divider text-secondary-soft d-block my-3 mx-2 fw-semibold text-uppercase">
                {{ _trans('common' . '.' . $group['group']) }}
            </span>
        @endif

        {{-- Menu Items --}}
        @foreach ($group['items'] as $menu)
            <x-sidebar-item :icon="$menu['icon']" :title="$menu['title']" :route="$menu['route'] ?? null" :activeRoutes="$menu['activeRoutes'] ?? []" :permission="$menu['permission'] ?? null"
                :items="$menu['items'] ?? null" :anyPermissions="$menu['anyPermissions'] ?? []" :isProAddon="$menu['isProAddon'] ?? false" :hasFeature="$menu['hasFeature'] ?? null" />
        @endforeach
    @endforeach
</ul>
