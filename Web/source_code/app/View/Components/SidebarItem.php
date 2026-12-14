<?php

namespace App\View\Components;

use Illuminate\View\Component;

class SidebarItem extends Component
{
    public $icon;

    public $title;

    public $items;

    public $route;

    public $permission;

    public $allRoutes;

    public $activeRoutes = [];

    public $allPermissions;

    public $isProAddon;

    public function __construct(
        $icon,
        $title,
        $items = [],
        $route = null,
        $activeRoutes = [],
        $permission = null,
        $isProAddon = false,
    ) {
        $this->icon = $icon;
        $this->title = $title;
        $this->isProAddon = $isProAddon;
        $this->permission = $permission;
        $this->route = $route;
        $this->activeRoutes = $activeRoutes;

        // For single item, prepare resolvedActiveRoutes
        $this->activeRoutes = array_merge($activeRoutes ?? [], $route ? [$route] : []);

        // Process and enrich dropdown items, filtering out items without permission
        $filteredItems = collect($items)->map(function ($item) {
            $resolvedActiveRoutes = array_merge($item['activeRoutes'] ?? [], [$item['route']]);
            $item['activeRoutes'] = $resolvedActiveRoutes;

            // Calculate access-related booleans
            $item['hasPermission'] = isset($item['permission']) ? hasPermission($item['permission']) : true;

            return $item;
        })->filter(function ($item) {
            return $item['hasPermission'];
        })->values()->all();

        // If exactly one item remains, promote it to a single menu item
        if (count($filteredItems) === 1) {
            $singleItem = $filteredItems[0];
            $this->route = $singleItem['route'];
            $this->activeRoutes = $singleItem['activeRoutes'];
            $this->permission = $singleItem['permission'] ?? null;
            $this->title = ($singleItem['single_item_label'] ?? $singleItem['label']) ?? $this->title; // Use sub-item label if available
            $this->items = []; // Set items to empty to trigger single item rendering
        } else {
            $this->items = $filteredItems;
        }

        // All child routes
        $this->allRoutes = collect($this->items)->pluck('activeRoutes')->flatten()->filter()->values()->all();

        // All child permissions
        $this->allPermissions = collect($this->items)->pluck('permission')->filter()->unique()->values()->all();
    }

    public function render()
    {
        return view('components.sidebar-item');
    }
}
