<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class AddonInstall extends Command
{
    protected $signature = 'addon:install {name}';

    protected $description = 'Install a given addon by running its installer';

    protected array $mustSeeds = [
        'SyncAttendanceDevices',
        'CrossChexCloud',
        'SocialNotify',
        'Credential',
        'ProjectManagement',
    ];

    public function handle()
    {
        $module = $this->argument('name');
        $moduleSlug = Str::slug($module);

        $this->info("Installing addon: {$module}");

        try {
            $this->call('module:enable', [
                'module' => $module,
            ]);

            $this->call('module:migrate', [
                'module' => $module,
                '--force' => true,
            ]);

            if (config('app.app_demo') || in_array($module, $this->mustSeeds)) {
                $this->call('module:seed', [
                    'module' => $module,
                    '--force' => true,
                ]);
            }

            $storageFolder = module_path($module, 'Storage');
            if (is_dir($storageFolder)) {
                $this->call('vendor:publish', [
                    '--tag' => $moduleSlug.'-module-storage',
                    '--force' => true,
                ]);
            }

            $this->info('Installation successful');
        } catch (Throwable $e) {
            Log::error("Addon installation failed for {$module}: ".$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            $this->error('Installation failed: '.$e->getMessage());
        }
    }
}
