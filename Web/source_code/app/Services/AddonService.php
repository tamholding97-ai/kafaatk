<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Nwidart\Modules\Facades\Module;
use Throwable;
use ZipArchive;

class AddonService
{
    /**
     * Required files that must exist in the addon root directory
     */
    protected array $requiredFiles = [
        'composer.json',
        'module.json',
        'permissions.json',
        'sidebar-menu.json',
    ];

    /**
     * Required directories for a valid module
     */
    protected array $requiredDirs = [
        'routes',
        'app/Providers',
    ];

    /**
     * Extract uploaded ZIP to temp storage and validate
     *
     * @return array{success: bool, token?: string, errors?: array, addon_info?: array}
     */
    public function extractToTemp(UploadedFile $file): array
    {
        try {
            // Store the uploaded file
            $zipPath = $file->store('addon-temp');
            $tempFilePath = Storage::path($zipPath);

            $zip = new ZipArchive;
            if ($zip->open($tempFilePath) !== true) {
                Storage::delete($zipPath);

                return [
                    'success' => false,
                    'errors' => ['Failed to open ZIP file'],
                ];
            }

            // Detect module root from module.json
            $moduleJsonPath = collect(range(0, $zip->numFiles - 1))
                ->map(fn ($i) => $zip->getNameIndex($i))
                ->first(fn ($name) => str_ends_with($name, 'module.json'));

            if (! $moduleJsonPath) {
                $zip->close();
                Storage::delete($zipPath);

                return [
                    'success' => false,
                    'errors' => ['module.json not found in ZIP'],
                ];
            }

            // Get the root folder name
            $pathParts = explode('/', $moduleJsonPath);
            $rootFolder = count($pathParts) > 1 ? $pathParts[0] : '';

            // Validate structure
            $validation = $this->validateZipStructure($zip, $rootFolder);

            if (! $validation['valid']) {
                $zip->close();
                Storage::delete($zipPath);

                return [
                    'success' => false,
                    'errors' => $validation['errors'],
                ];
            }

            // Read addon info from module.json
            $moduleJsonContent = $zip->getFromName($moduleJsonPath);
            $addonInfo = json_decode($moduleJsonContent, true);

            if (! $addonInfo || empty($addonInfo['name'])) {
                $zip->close();
                Storage::delete($zipPath);

                return [
                    'success' => false,
                    'errors' => ['Invalid module.json: missing "name" field'],
                ];
            }

            // Check if module already exists
            $modulePath = base_path("Modules/{$rootFolder}");
            $alreadyExists = File::exists($modulePath);

            // Generate a unique token for this upload
            $token = Str::uuid()->toString();

            // Create temp extraction folder
            $tempExtractPath = storage_path("app/addon-preview/{$token}");
            File::ensureDirectoryExists($tempExtractPath);
            $zip->extractTo($tempExtractPath);
            $zip->close();

            // Store metadata for later use
            Storage::put("addon-preview/{$token}/metadata.json", json_encode([
                'zip_path' => $zipPath,
                'root_folder' => $rootFolder,
                'addon_info' => $addonInfo,
                'already_exists' => $alreadyExists,
                'created_at' => now()->toIso8601String(),
            ]));

            return [
                'success' => true,
                'token' => $token,
                'addon_info' => $addonInfo,
                'root_folder' => $rootFolder,
                'already_exists' => $alreadyExists,
                'validation' => $validation,
            ];
        } catch (Throwable $e) {
            Log::error('AddonService::extractToTemp failed: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'errors' => [$e->getMessage()],
            ];
        }
    }

    /**
     * Validate ZIP structure for required files and directories
     */
    protected function validateZipStructure(ZipArchive $zip, string $rootFolder): array
    {
        $errors = [];
        $foundFiles = [];

        // Get all files in the ZIP
        $allFiles = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $allFiles[] = $zip->getNameIndex($i);
        }

        // Check required files
        foreach ($this->requiredFiles as $requiredFile) {
            $path = $rootFolder ? "{$rootFolder}/{$requiredFile}" : $requiredFile;
            $exists = in_array($path, $allFiles);

            if ($exists) {
                $foundFiles[$requiredFile] = true;
            } else {
                $foundFiles[$requiredFile] = false;
                $errors[] = "Missing required file: {$requiredFile}";
            }
        }

        // Check required directories
        foreach ($this->requiredDirs as $requiredDir) {
            $path = $rootFolder ? "{$rootFolder}/{$requiredDir}/" : "{$requiredDir}/";
            $exists = collect($allFiles)->contains(
                fn ($file) => str_starts_with($file, $path)
            );

            if (! $exists) {
                $errors[] = "Missing required directory: {$requiredDir}";
            }
        }

        // Validate module.json content
        $moduleJsonPath = $rootFolder ? "{$rootFolder}/module.json" : 'module.json';
        $stream = $zip->getStream($moduleJsonPath);

        if ($stream) {
            $json = json_decode(stream_get_contents($stream), true);
            fclose($stream);

            $requiredKeys = ['name', 'alias', 'providers'];
            foreach ($requiredKeys as $key) {
                if (! array_key_exists($key, $json) || empty($json[$key])) {
                    $errors[] = "module.json missing required key: {$key}";
                }
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'found_files' => $foundFiles,
        ];
    }

    /**
     * Get preview data for a pending addon installation
     */
    public function getPreviewData(string $token): ?array
    {
        $metadataPath = "addon-preview/{$token}/metadata.json";

        if (! Storage::exists($metadataPath)) {
            return null;
        }

        $metadata = json_decode(Storage::get($metadataPath), true);

        if (! $metadata) {
            return null;
        }

        // Check if preview has expired (24 hours)
        $createdAt = \Carbon\Carbon::parse($metadata['uploaded_at'] ?? $metadata['created_at'] ?? now());
        if ($createdAt->diffInHours(now()) > 24) {
            $this->cleanupTemp($token);

            return null;
        }

        return $metadata;
    }

    /**
     * Install addon from temp storage
     */
    public function installFromTemp(string $token): array
    {
        try {
            $metadata = $this->getPreviewData($token);

            if (! $metadata) {
                return [
                    'success' => false,
                    'message' => 'Invalid or expired installation token',
                ];
            }

            $rootFolder = $metadata['root_folder'];
            $tempExtractPath = storage_path("app/addon-preview/{$token}/{$rootFolder}");
            $modulePath = base_path("Modules/{$rootFolder}");

            // If module already exists, remove it first
            if ($metadata['already_exists']) {
                $this->deleteAddonFiles($rootFolder);
            }

            // Move extracted files to Modules directory
            File::ensureDirectoryExists(base_path('Modules'));
            File::copyDirectory($tempExtractPath, $modulePath);

            // Update modules_statuses.json
            $this->updateModulesStatus($rootFolder, false);

            // Clean up temp files
            $this->cleanupTemp($token);

            return [
                'success' => true,
                'message' => 'Addon installed successfully',
                'addon_name' => $rootFolder,
            ];
        } catch (Throwable $e) {
            Log::error('AddonService::installFromTemp failed: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Update modules_statuses.json file
     */
    protected function updateModulesStatus(string $moduleName, bool $enabled): bool
    {
        $statusFile = base_path('modules_statuses.json');

        if (! file_exists($statusFile)) {
            $json = [];
        } else {
            $json = json_decode(file_get_contents($statusFile), true) ?? [];
        }

        $json[$moduleName] = $enabled;

        return (bool) file_put_contents($statusFile, json_encode($json, JSON_PRETTY_PRINT));
    }

    /**
     * Clean up temp files for a token
     */
    public function cleanupTemp(string $token): void
    {
        $tempPath = storage_path("app/addon-preview/{$token}");

        if (File::isDirectory($tempPath)) {
            File::deleteDirectory($tempPath);
        }

        // Also delete the original ZIP if it exists
        $metadataPath = "addon-preview/{$token}/metadata.json";
        if (Storage::exists($metadataPath)) {
            $metadata = json_decode(Storage::get($metadataPath), true);
            if (! empty($metadata['zip_path'])) {
                Storage::delete($metadata['zip_path']);
            }
        }
    }

    /**
     * Get all installed addons with their info
     */
    public function getAllAddons(): array
    {
        $modules = Module::all();
        $addons = [];

        foreach ($modules as $module) {
            $name = $module->getName();
            $modulePath = $module->getPath();
            $composerPath = $modulePath.'/composer.json';
            $moduleJsonPath = $modulePath.'/module.json';

            $composer = file_exists($composerPath) ? json_decode(file_get_contents($composerPath), true) : [];
            $moduleJson = file_exists($moduleJsonPath) ? json_decode(file_get_contents($moduleJsonPath), true) : [];

            // Skip modules with hidden or private visibility
            $visibility = $moduleJson['visibility'] ?? 'public';
            if (in_array($visibility, ['hidden', 'private'])) {
                continue;
            }

            $displayName = $moduleJson['title'] ?? $moduleJson['name'] ?? $composer['name'] ?? $name;

            // Use route to serve icon directly from Modules directory
            $icon = route('addons.moduleIcon', ['module' => $name]);

            $addons[] = [
                'name' => $name,
                'display_name' => $displayName,
                'description' => $moduleJson['description'] ?? $composer['description'] ?? '',
                'version' => $moduleJson['version'] ?? $composer['version'] ?? '1.0.0',
                'author' => $composer['authors'][0]['name'] ?? $moduleJson['author'] ?? 'Unknown',
                'icon' => $icon,
                'enabled' => $module->isEnabled(),
                'is_installed' => $this->isInstalled($name),
                'path' => $modulePath,
                'uninstall' => $moduleJson['uninstall'] ?? null,
            ];
        }

        return $addons;
    }

    /**
     * Get module info from module.json
     */
    protected function getModuleInfo(string $modulePath): ?array
    {
        $jsonPath = $modulePath.'/module.json';

        if (! file_exists($jsonPath)) {
            return null;
        }

        $info = json_decode(file_get_contents($jsonPath), true);

        return ! empty($info['name']) ? $info : null;
    }

    /**
     * Change addon status (enable/disable)
     */
    public function changeStatus(string $addonName, bool $enable): array
    {
        try {
            if (! Module::has($addonName)) {
                return [
                    'success' => false,
                    'message' => 'Addon not found',
                ];
            }

            if ($enable) {
                // Get install steps from install.json or use default
                $result = $this->executeInstallSteps($addonName);

                if (! $result['success']) {
                    return $result;
                }
            } else {
                // Execute uninstall steps if available
                $uninstallSteps = $this->getUninstallSteps($addonName);

                if (! empty($uninstallSteps)) {
                    foreach ($uninstallSteps as $step) {
                        $this->executeStep($addonName, $step);
                    }
                } else {
                    // Default: just disable the module
                    Module::disable($addonName);
                }
            }

            Artisan::call('optimize:clear');

            return [
                'success' => true,
                'message' => $enable ? 'Addon enabled successfully' : 'Addon disabled successfully',
            ];
        } catch (Throwable $e) {
            Log::error('AddonService::changeStatus failed: '.$e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get installation steps from install.json
     */
    public function getInstallSteps(string $addonName): array
    {
        $installJson = $this->getInstallJson($addonName);

        if (! $installJson || empty($installJson['steps'])) {
            // Return default steps if install.json doesn't exist
            return $this->getDefaultInstallSteps($addonName);
        }

        return $installJson['steps'];
    }

    /**
     * Get uninstall steps from install.json
     */
    public function getUninstallSteps(string $addonName): array
    {
        $installJson = $this->getInstallJson($addonName);

        if (! $installJson || empty($installJson['uninstall_steps'])) {
            // Return default uninstall steps
            return [
                ['type' => 'disable', 'description' => 'Disable the module'],
            ];
        }

        return $installJson['uninstall_steps'];
    }

    /**
     * Read install.json file for an addon
     */
    protected function getInstallJson(string $addonName): ?array
    {
        // First try to find in temp storage (for wizard preview)
        $tempPaths = storage_path('app/addon-preview');
        if (is_dir($tempPaths)) {
            $tokens = scandir($tempPaths);
            foreach ($tokens as $token) {
                if ($token === '.' || $token === '..') {
                    continue;
                }
                $tempInstallPath = storage_path("app/addon-preview/{$token}/{$addonName}/install.json");
                if (file_exists($tempInstallPath)) {
                    $content = file_get_contents($tempInstallPath);
                    $json = json_decode($content, true);

                    return is_array($json) ? $json : null;
                }
            }
        }

        // Then try the Modules directory (for installed addons)
        $installJsonPath = base_path("Modules/{$addonName}/install.json");

        if (! file_exists($installJsonPath)) {
            return null;
        }

        $content = file_get_contents($installJsonPath);
        $json = json_decode($content, true);

        return is_array($json) ? $json : null;
    }

    /**
     * Check if a module requires seeding based on its install.json
     */
    protected function moduleRequiresSeeding(string $addonName): bool
    {
        $installJson = $this->getInstallJson($addonName);

        if (! $installJson || empty($installJson['steps'])) {
            return false;
        }

        // Check if any step is a seed step with demo_or_required condition
        foreach ($installJson['steps'] as $step) {
            if (($step['type'] ?? '') === 'seed' && ($step['condition'] ?? '') === 'demo_or_required') {
                return true;
            }
        }

        return false;
    }

    /**
     * Get default installation steps for addons without install.json
     */
    protected function getDefaultInstallSteps(string $addonName): array
    {
        $steps = [
            [
                'type' => 'enable',
                'description' => 'Enable the module',
            ],
            [
                'type' => 'migrate',
                'description' => 'Run database migrations',
                'options' => ['force' => true],
            ],
        ];

        // Add seed step for demo mode or if module's install.json requires seeding
        if (config('app.app_demo') || $this->moduleRequiresSeeding($addonName)) {
            $steps[] = [
                'type' => 'seed',
                'description' => 'Seed initial data',
                'options' => ['force' => true],
            ];
        }

        // Add publish step if Storage folder exists
        $storageFolder = base_path("Modules/{$addonName}/Storage");
        if (is_dir($storageFolder)) {
            $steps[] = [
                'type' => 'publish',
                'description' => 'Publish module storage assets',
                'options' => [
                    'tag' => Str::slug($addonName).'-module-storage',
                    'force' => true,
                ],
            ];
        }

        return $steps;
    }

    /**
     * Execute all installation steps for an addon
     */
    public function executeInstallSteps(string $addonName): array
    {
        $steps = $this->getInstallSteps($addonName);
        $executedSteps = [];
        $errors = [];

        foreach ($steps as $index => $step) {
            // Check step conditions
            if (! $this->shouldExecuteStep($addonName, $step)) {
                $executedSteps[] = [
                    'step' => $step['type'],
                    'description' => $step['description'] ?? '',
                    'status' => 'skipped',
                    'reason' => 'Condition not met',
                ];

                continue;
            }

            try {
                $result = $this->executeStep($addonName, $step);

                $executedSteps[] = [
                    'step' => $step['type'],
                    'description' => $step['description'] ?? '',
                    'status' => $result['success'] ? 'success' : 'failed',
                    'message' => $result['message'] ?? null,
                ];

                if (! $result['success']) {
                    $errors[] = "Step '{$step['type']}' failed: ".($result['message'] ?? 'Unknown error');
                }
            } catch (Throwable $e) {
                $executedSteps[] = [
                    'step' => $step['type'],
                    'description' => $step['description'] ?? '',
                    'status' => 'failed',
                    'message' => $e->getMessage(),
                ];
                $errors[] = "Step '{$step['type']}' failed: ".$e->getMessage();

                Log::error("Addon install step failed: {$step['type']}", [
                    'addon' => $addonName,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        return [
            'success' => empty($errors),
            'message' => empty($errors) ? 'Installation completed successfully' : 'Installation completed with errors',
            'steps' => $executedSteps,
            'errors' => $errors,
        ];
    }

    /**
     * Check if a step should be executed based on its conditions
     */
    protected function shouldExecuteStep(string $addonName, array $step): bool
    {
        if (empty($step['condition'])) {
            return true;
        }

        $condition = $step['condition'];

        switch ($condition) {
            case 'demo_or_required':
                return config('app.app_demo') || $this->moduleRequiresSeeding($addonName);

            case 'has_storage':
                $storageFolder = base_path("Modules/{$addonName}/Storage");

                return is_dir($storageFolder);

            case 'demo_mode':
                return config('app.app_demo');

            case 'production':
                return config('app.env') === 'production';

            case 'always':
                return true;

            case 'never':
                return false;

            default:
                // Check if it's a config value condition
                if (str_starts_with($condition, 'config:')) {
                    $configKey = substr($condition, 7);

                    return (bool) config($configKey);
                }

                return true;
        }
    }

    /**
     * Execute a single installation step
     */
    protected function executeStep(string $addonName, array $step): array
    {
        $type = $step['type'] ?? '';
        $options = $step['options'] ?? [];

        try {
            switch ($type) {
                case 'enable':
                    Module::enable($addonName);
                    // Regenerate autoload after enabling to ensure ServiceProvider is available
                    $this->runComposerDumpAutoload();

                    return ['success' => true, 'message' => 'Module enabled'];

                case 'disable':
                    Module::disable($addonName);

                    return ['success' => true, 'message' => 'Module disabled'];

                case 'migrate':
                    // Use module:migrate command from nwidart/laravel-modules package
                    Artisan::call('module:migrate', [
                        'module' => $addonName,
                        '--force' => true,
                    ]);

                    $output = Artisan::output();

                    return ['success' => true, 'message' => 'Migrations executed', 'output' => $output];

                case 'migrate_rollback':
                    $this->runArtisanInProcess('module:migrate-rollback', [
                        'module' => $addonName,
                        '--force' => true,
                    ]);

                    return ['success' => true, 'message' => 'Migrations rolled back'];

                case 'seed':
                    Artisan::call('module:seed', [
                        'module' => $addonName,
                        '--force' => true,
                    ]);
                    $output = Artisan::output();

                    return ['success' => true, 'message' => 'Seeders executed', 'output' => $output];

                case 'publish_storage':
                    // Publish storage assets with module-specific tag
                    $tag = strtolower($addonName).'-module-storage';
                    if (! empty($options['tag'])) {
                        $tag = $options['tag'];
                    }

                    Artisan::call('vendor:publish', [
                        '--tag' => $tag,
                    ]);

                    $output = Artisan::output();

                    return ['success' => true, 'message' => 'Storage assets published', 'output' => $output];

                case 'publish':
                    Artisan::call('module:publish', [
                        'module' => $addonName,
                    ]);
                    $output = Artisan::output();

                    return ['success' => true, 'message' => 'Module assets published', 'output' => $output];

                case 'artisan':
                    // Custom artisan command
                    if (empty($options['command'])) {
                        return ['success' => false, 'message' => 'No artisan command specified'];
                    }
                    $command = $options['command'];
                    $args = $options['arguments'] ?? [];
                    $this->runArtisanInProcess($command, $args);

                    return ['success' => true, 'message' => "Command '{$command}' executed"];

                case 'optimize':
                    $this->runArtisanInProcess('optimize:clear', []);

                    return ['success' => true, 'message' => 'Cache cleared'];

                case 'composer_dump':
                    $this->runComposerDumpAutoload();

                    return ['success' => true, 'message' => 'Autoload regenerated'];

                default:
                    return ['success' => false, 'message' => "Unknown step type: {$type}"];
            }
        } catch (\Throwable $e) {
            Log::error("Step execution failed: {$type}", [
                'addon' => $addonName,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Run composer dump-autoload command
     */
    protected function runComposerDumpAutoload(): void
    {
        $basePath = base_path();
        $command = 'composer dump-autoload -o';

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            exec("cd /d \"{$basePath}\" && {$command} 2>&1", $output, $returnCode);
        } else {
            exec("cd \"{$basePath}\" && {$command} 2>&1", $output, $returnCode);
        }

        if ($returnCode !== 0) {
            Log::warning('Composer dump-autoload failed', ['output' => implode("\n", $output)]);
        }
    }

    /**
     * Get the CLI PHP binary. When running under PHP-FPM, PHP_BINARY points to php-fpm
     * which cannot run artisan; resolve the CLI php path so it works without PATH (e.g. macOS).
     */
    protected function getPhpCliBinary(): string
    {
        $binary = PHP_BINARY;
        $configured = config('app.php_cli_path');
        if (! empty($configured) && file_exists($configured)) {
            return $configured;
        }
        if (str_contains($binary, 'php-fpm') || str_ends_with($binary, 'fpm')) {
            $resolved = @realpath($binary) ?: $binary;
            $dir = dirname($resolved);
            $cliName = DIRECTORY_SEPARATOR === '\\' ? 'php.exe' : 'php';
            $candidates = [
                $dir.DIRECTORY_SEPARATOR.$cliName,
                str_replace('php-fpm', $cliName, $resolved),
                str_replace('fpm', '', $resolved),
            ];
            $parentDir = dirname($dir);
            if (str_contains($dir, 'sbin')) {
                $candidates[] = $parentDir.DIRECTORY_SEPARATOR.'bin'.DIRECTORY_SEPARATOR.$cliName;
            }
            if (DIRECTORY_SEPARATOR !== '\\') {
                $candidates[] = '/opt/homebrew/opt/php/bin/php';
                $candidates[] = '/usr/local/opt/php/bin/php';
            }
            foreach ($candidates as $path) {
                if ($path !== $binary && file_exists($path)) {
                    return $path;
                }
            }
            throw new \RuntimeException(
                'PHP CLI binary could not be resolved (running under PHP-FPM). Set PHP_CLI_PATH in .env to your CLI php path, e.g. /opt/homebrew/opt/php/bin/php on macOS.'
            );
        }

        return $binary;
    }

    /**
     * Run artisan command in a separate process
     * This ensures the module is properly loaded
     */
    protected function runArtisanInProcess(string $command, array $args = []): string
    {
        $basePath = base_path();
        $php = $this->getPhpCliBinary();
        $artisan = $basePath.DIRECTORY_SEPARATOR.'artisan';

        // Separate positional arguments from options
        $positionalArgs = '';
        $optionArgs = '';

        foreach ($args as $key => $value) {
            if (is_int($key)) {
                // Numeric key = positional argument
                $positionalArgs .= ' '.escapeshellarg($value);
            } elseif (str_starts_with($key, '--')) {
                // Option with -- prefix
                if (is_bool($value)) {
                    if ($value) {
                        $optionArgs .= " {$key}";
                    }
                } else {
                    $optionArgs .= " {$key}=".escapeshellarg($value);
                }
            } else {
                // Named positional argument (like 'module' => 'Credential')
                // Pass the value as a positional argument
                $positionalArgs .= ' '.escapeshellarg($value);
            }
        }

        $fullCommand = "\"{$php}\" \"{$artisan}\" {$command}{$positionalArgs}{$optionArgs}";

        Log::info("Running artisan command: {$fullCommand}");

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            exec("cd /d \"{$basePath}\" && {$fullCommand} 2>&1", $output, $returnCode);
        } else {
            exec("cd \"{$basePath}\" && {$fullCommand} 2>&1", $output, $returnCode);
        }

        $outputStr = implode("\n", $output);

        Log::info('Artisan command output', [
            'command' => $fullCommand,
            'output' => $outputStr,
            'return_code' => $returnCode,
        ]);

        if ($returnCode !== 0) {
            Log::error("Artisan command failed: {$command}", [
                'full_command' => $fullCommand,
                'output' => $outputStr,
                'return_code' => $returnCode,
            ]);
            throw new \RuntimeException("Command failed: {$outputStr}");
        }

        return $outputStr;
    }

    /**
     * Delete an addon completely
     */
    public function deleteAddon(string $addonName): array
    {
        try {
            if (! Module::has($addonName)) {
                return [
                    'success' => false,
                    'message' => 'Addon not found',
                ];
            }

            // Disable the module first
            if (Module::isEnabled($addonName)) {
                Module::disable($addonName);
            }

            // Rollback migrations
            try {
                Artisan::call('module:migrate-rollback', [
                    'module' => $addonName,
                    '--force' => true,
                ]);
            } catch (Throwable $e) {
                Log::warning("Migration rollback failed for {$addonName}: ".$e->getMessage());
            }

            // Delete files
            $this->deleteAddonFiles($addonName);

            // Remove from modules_statuses.json
            $this->removeFromModulesStatus($addonName);

            // Clear cache
            Artisan::call('optimize:clear');

            return [
                'success' => true,
                'message' => 'Addon deleted successfully',
            ];
        } catch (Throwable $e) {
            Log::error('AddonService::deleteAddon failed: '.$e->getMessage());

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Delete addon files from the Modules directory
     */
    protected function deleteAddonFiles(string $addonName): bool
    {
        $modulePath = base_path("Modules/{$addonName}");

        if (File::isDirectory($modulePath)) {
            return File::deleteDirectory($modulePath);
        }

        return false;
    }

    /**
     * Remove addon from modules_statuses.json
     */
    protected function removeFromModulesStatus(string $moduleName): bool
    {
        $statusFile = base_path('modules_statuses.json');

        if (! file_exists($statusFile)) {
            return true;
        }

        $json = json_decode(file_get_contents($statusFile), true) ?? [];
        unset($json[$moduleName]);

        return (bool) file_put_contents($statusFile, json_encode($json, JSON_PRETTY_PRINT));
    }

    /**
     * Get installation steps formatted for wizard display
     */
    public function getInstallStepsForWizard(string $token): array
    {
        $metadata = $this->getPreviewData($token);

        if (! $metadata) {
            return [];
        }

        $rootFolder = $metadata['root_folder'];
        $steps = $this->getInstallSteps($rootFolder);

        // Format all steps for wizard display (don't filter by conditions yet)
        $formattedSteps = [];
        foreach ($steps as $index => $step) {
            $formattedSteps[] = [
                'index' => $index,
                'type' => $step['type'],
                'title' => $step['title'] ?? $this->getDefaultStepTitle($step['type']),
                'description' => $step['description'] ?? '',
                'icon' => $step['icon'] ?? $this->getDefaultStepIcon($step['type']),
                'status' => 'pending', // pending, in-progress, completed, failed, skipped
                'condition' => $step['condition'] ?? null,
            ];
        }

        return $formattedSteps;
    }

    /**
     * Get default step title based on type
     */
    protected function getDefaultStepTitle(string $type): string
    {
        return match ($type) {
            'enable' => 'Enable Module',
            'disable' => 'Disable Module',
            'migrate' => 'Database Migration',
            'migrate_rollback' => 'Rollback Migration',
            'seed' => 'Seed Data',
            'publish' => 'Publish Assets',
            'publish_storage' => 'Publish Storage',
            'artisan' => 'Run Command',
            'optimize' => 'Optimize Cache',
            'composer_dump' => 'Update Autoload',
            default => ucfirst(str_replace('_', ' ', $type)),
        };
    }

    /**
     * Get default step icon based on type
     */
    protected function getDefaultStepIcon(string $type): string
    {
        return match ($type) {
            'enable' => 'las la-toggle-on',
            'disable' => 'las la-toggle-off',
            'migrate' => 'las la-database',
            'migrate_rollback' => 'las la-undo',
            'seed' => 'las la-seedling',
            'publish' => 'las la-folder-open',
            'publish_storage' => 'las la-hdd',
            'artisan' => 'las la-terminal',
            'optimize' => 'las la-rocket',
            'composer_dump' => 'las la-sync',
            default => 'las la-cog',
        };
    }

    /**
     * Execute a single installation step by index
     */
    public function executeSingleStep(string $token, int $stepIndex): array
    {
        try {
            $metadata = $this->getPreviewData($token);

            if (! $metadata) {
                return [
                    'success' => false,
                    'message' => 'Invalid or expired installation token',
                ];
            }

            $rootFolder = $metadata['root_folder'];
            $steps = $this->getInstallSteps($rootFolder);

            if (! isset($steps[$stepIndex])) {
                return [
                    'success' => false,
                    'message' => 'Invalid step index',
                ];
            }

            $step = $steps[$stepIndex];

            // Check if step should be executed
            if (! $this->shouldExecuteStep($rootFolder, $step)) {
                return [
                    'success' => true,
                    'message' => 'Step skipped due to condition',
                    'skipped' => true,
                ];
            }

            // Execute the step normally (files should already be uploaded)
            $result = $this->executeStep($rootFolder, $step);

            // Update metadata with step progress
            $this->updateStepProgress($token, $stepIndex, $result['success']);

            return [
                'success' => $result['success'],
                'message' => $result['message'] ?? ($result['success'] ? 'Step completed successfully' : 'Step failed'),
                'step_type' => $step['type'],
            ];
        } catch (Throwable $e) {
            Log::error('AddonService::executeSingleStep failed: '.$e->getMessage(), [
                'token' => $token,
                'step_index' => $stepIndex,
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Update step progress in metadata
     */
    protected function updateStepProgress(string $token, int $stepIndex, bool $success): void
    {
        $metadataPath = "addon-preview/{$token}/metadata.json";

        if (! Storage::exists($metadataPath)) {
            return;
        }

        $metadata = json_decode(Storage::get($metadataPath), true);

        if (! isset($metadata['step_progress'])) {
            $metadata['step_progress'] = [];
        }

        $metadata['step_progress'][$stepIndex] = [
            'completed' => $success,
            'timestamp' => now()->toIso8601String(),
        ];

        Storage::put($metadataPath, json_encode($metadata));
    }

    /**
     * Upload plugin files from temp to Modules directory
     */
    public function uploadPlugin(string $token): array
    {
        try {
            $metadata = $this->getPreviewData($token);

            if (! $metadata) {
                return [
                    'success' => false,
                    'message' => 'Invalid or expired installation token',
                ];
            }

            $rootFolder = $metadata['root_folder'];
            $tempExtractPath = storage_path("app/addon-preview/{$token}/{$rootFolder}");
            $modulePath = base_path("Modules/{$rootFolder}");

            // Check if already uploaded
            if (File::isDirectory($modulePath)) {
                return [
                    'success' => true,
                    'message' => 'Plugin files already uploaded',
                    'already_uploaded' => true,
                ];
            }

            // If module already exists in a different location, remove it first
            if ($metadata['already_exists']) {
                $this->deleteAddonFiles($rootFolder);
            }

            // Copy extracted files to Modules directory
            File::ensureDirectoryExists(base_path('Modules'));
            File::copyDirectory($tempExtractPath, $modulePath);

            // Update modules_statuses.json (disabled by default)
            $this->updateModulesStatus($rootFolder, false);

            return [
                'success' => true,
                'message' => 'Plugin files uploaded successfully',
                'addon_name' => $rootFolder,
            ];
        } catch (Throwable $e) {
            Log::error('AddonService::uploadPlugin failed: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Complete the installation after all steps are executed
     */
    public function completeInstallation(string $token): array
    {
        try {
            $metadata = $this->getPreviewData($token);

            if (! $metadata) {
                return [
                    'success' => false,
                    'message' => 'Invalid or expired installation token',
                ];
            }

            $rootFolder = $metadata['root_folder'];

            // Mark addon as installed
            $this->markAsInstalled($rootFolder);

            // Clear cache
            Artisan::call('optimize:clear');

            // Clean up temp files
            $this->cleanupTemp($token);

            return [
                'success' => true,
                'message' => 'Addon installed successfully',
            ];
        } catch (Throwable $e) {
            Log::error('AddonService::completeInstallation failed: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Mark addon as installed by creating a marker file
     */
    protected function markAsInstalled(string $addonName): bool
    {
        try {
            $markerPath = $this->getInstalledMarkerPath($addonName);
            $markerDir = dirname($markerPath);

            if (! is_dir($markerDir)) {
                return false; // Module directory doesn't exist
            }

            $metadata = [
                'installed_at' => now()->toDateTimeString(),
                'installed_by' => 'wizard',
                'version' => $this->getAddonVersion($addonName),
            ];

            return (bool) file_put_contents($markerPath, json_encode($metadata, JSON_PRETTY_PRINT));
        } catch (Throwable $e) {
            Log::error("Failed to mark addon as installed: {$addonName}", [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Check if addon is properly installed (has marker file)
     */
    public function isInstalled(string $addonName): bool
    {
        return file_exists($this->getInstalledMarkerPath($addonName));
    }

    /**
     * Get path to installation marker file
     */
    protected function getInstalledMarkerPath(string $addonName): string
    {
        return base_path("Modules/{$addonName}/.installed");
    }

    /**
     * Get addon version from composer.json or module.json
     */
    protected function getAddonVersion(string $addonName): string
    {
        $composerPath = base_path("Modules/{$addonName}/composer.json");
        if (file_exists($composerPath)) {
            $composer = json_decode(file_get_contents($composerPath), true);
            if (! empty($composer['version'])) {
                return $composer['version'];
            }
        }

        $modulePath = base_path("Modules/{$addonName}/module.json");
        if (file_exists($modulePath)) {
            $module = json_decode(file_get_contents($modulePath), true);
            if (! empty($module['version'])) {
                return $module['version'];
            }
        }

        return '1.0.0';
    }

    /**
     * Create preview token for existing module (for installation wizard)
     */
    public function createPreviewForExistingModule(string $addonName): ?string
    {
        try {
            if (! Module::has($addonName)) {
                return null;
            }

            $module = Module::find($addonName);
            $modulePath = $module->getPath();

            // Read module info
            $composerPath = $modulePath.'/composer.json';
            $moduleJsonPath = $modulePath.'/module.json';

            $composer = file_exists($composerPath) ? json_decode(file_get_contents($composerPath), true) : [];
            $moduleJson = file_exists($moduleJsonPath) ? json_decode(file_get_contents($moduleJsonPath), true) : [];

            $addonInfo = [
                'name' => $moduleJson['name'] ?? $composer['name'] ?? $addonName,
                'description' => $moduleJson['description'] ?? $composer['description'] ?? '',
                'version' => $moduleJson['version'] ?? $composer['version'] ?? '1.0.0',
                'author' => $composer['authors'][0]['name'] ?? $moduleJson['author'] ?? 'Unknown',
                'keywords' => $composer['keywords'] ?? [],
            ];

            // Generate token
            $token = Str::random(40);

            // Create metadata (module already exists in Modules directory)
            $metadata = [
                'root_folder' => $addonName,
                'addon_info' => $addonInfo,
                'already_exists' => false, // Don't delete, we're just installing
                'uploaded_at' => now()->toIso8601String(),
                'existing_module' => true, // Flag to indicate this is an existing module
            ];

            // Save metadata
            $metadataPath = "addon-preview/{$token}/metadata.json";
            Storage::put($metadataPath, json_encode($metadata));

            return $token;
        } catch (Throwable $e) {
            Log::error('Failed to create preview for existing module', [
                'addon' => $addonName,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
