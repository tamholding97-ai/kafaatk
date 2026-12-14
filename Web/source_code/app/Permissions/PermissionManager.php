<?php

namespace App\Permissions;

use Illuminate\Support\Facades\File;

class PermissionManager
{
    protected array $permissions = [];

    public function __construct()
    {
        $this->loadMainPermissions();
        $this->loadModulePermissions();
    }

    protected function loadMainPermissions(): void
    {
        $this->permissions = [];

        $path = base_path('app/Permissions');

        // Get all .json files in the directory
        $files = glob($path.'/*.json');

        foreach ($files as $file) {
            $data = json_decode(file_get_contents($file), true);

            if (is_array($data)) {
                // Merge recursively to avoid overwriting nested structures
                $this->permissions = array_merge_recursive($this->permissions, $data);
            }
        }
    }

    protected function loadModulePermissions(): void
    {
        $statusesPath = base_path('modules_statuses.json'); // <- Corrected path
        if (File::exists($statusesPath)) {
            $statuses = json_decode(file_get_contents($statusesPath), true) ?? [];

            foreach ($statuses as $module => $isActive) {
                if (! $isActive) {
                    continue;
                }

                $modulePermissionPath = module_path($module, 'permissions.json');
                if (file_exists($modulePermissionPath)) {
                    $modulePermissions = json_decode(file_get_contents($modulePermissionPath), true);
                    $this->permissions = array_merge_recursive($this->permissions, $modulePermissions);
                }
            }
        }
    }

    public function all()
    {
        return collect($this->permissions)
            ->sortBy('menu_order')
            ->mapWithKeys(fn ($module, $key) => [$key => $module['permissions'] ?? []]);
    }

    public function getModule(string $module): ?array
    {
        return $this->permissions[$module] ?? null;
    }
}
