@if ($items)
    {{-- Parent with dropdown --}}
    @if (empty($allPermissions) || hasAnyPermission($allPermissions))
        <li class="sidebar-menu-item {{ menuActiveByRoute($allRoutes, 'mm-show mm-active') }}">
            <a href="javascript:void(0)" class="parent-item-content has-arrow">
                <x-common.icons :name="$icon" class="text-secondary-soft " size="20" stroke-width="1.5" />
                <span class="on-half-expanded">
                    {{ config('app.app_demo') && $title == 'Payroll' ? _trans('common.Advanced Payroll') : _trans('common' . '.' . $title) }}
                </span>

                @if ($isProAddon && config('app.app_demo'))
                    <span class="badge text-bg-warning ml-auto mr-30">{{ _trans('common.PRO') }}</span>
                @endif
            </a>

            <ul class="child-menu-list mm-collapse">
                @foreach ($items as $item)
                    @if (isset($item['route']) && Route::has($item['route']))
                        <li class="sidebar-menu-item {{ menuActiveByRoute($item['activeRoutes']) }}">
                            <a href="{{ route($item['route']) }}">
                                <span>{{ _trans('common' . '.' . $item['label']) }}</span>
                                @if (($item['isProAddon'] ?? false) && config('app.app_demo'))
                                    <span class="badge text-bg-warning ml-auto mr-30">{{ _trans('common.PRO') }}</span>
                                @endif
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>
        </li>
    @endif
@else
    {{-- Single menu item --}}
    @if ((!$permission || hasPermission($permission)) && $route && Route::has($route))
        <li class="sidebar-menu-item">
            <a href="{{ route($route) }}" class="parent-item-content {{ menuActiveByRoute($activeRoutes) }}">
                <div class="icon icon-size-20  text-secondary-soft">
                    <x-common.icons :name="$icon" class="" size="20" stroke-width="1.5" />
                </div>
                <span>{{ _trans('common' . '.' . $title) }}</span>
                @if (($isProAddon ?? false) && config('app.app_demo'))
                    <span class="badge text-bg-warning">{{ _trans('common.PRO') }}</span>
                @endif
            </a>
        </li>
    @endif
@endif
