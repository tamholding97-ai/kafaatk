<?php

namespace Modules\Notification\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Modules\Notification\Services\NotificationService;
use Nwidart\Modules\Traits\PathNamespace;

class NotificationServiceProvider extends ServiceProvider
{
    use PathNamespace;

    protected string $name = 'Notification';

    protected string $nameLower = 'notification';

    /**
     * Boot the application events.
     */
    public function boot(): void
    {
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->name, 'database/migrations'));

        if (! $this->databaseIsReady()) {
            return;
        }

        if (! Schema::hasTable('notifications') || ! isModuleActive('Notification')) {
            return;
        }

        view()->composer(['notification::notification-menu'], function ($view) {
            $data['unreadNotifications'] = Auth::user()->unreadNotifications()->get() ?? [];
            $view->with($data);
        });

        $this->publishes([
            __DIR__.'/../../resources/assets' => public_path('modules/notification'),
        ], 'notification-assets');
    }

    /**
     * Register views.
     */
    public function registerViews(): void
    {
        $viewPath = resource_path('views/modules/'.$this->nameLower);
        $sourcePath = module_path($this->name, 'resources/views');

        $this->publishes([$sourcePath => $viewPath], ['views', $this->nameLower.'-module-views']);

        $this->loadViewsFrom(array_merge($this->getPublishableViewPaths(), [$sourcePath]), $this->nameLower);

        Blade::componentNamespace(config('modules.namespace').'\\'.$this->name.'\\View\\Components', $this->nameLower);
    }

    private function getPublishableViewPaths(): array
    {
        $paths = [];
        foreach (config('view.paths') as $path) {
            if (is_dir($path.'/modules/'.$this->nameLower)) {
                $paths[] = $path.'/modules/'.$this->nameLower;
            }
        }

        return $paths;
    }

    public function register(): void
    {
        $this->app->bind(NotificationService::class, function ($app) {
            return new NotificationService;
        });

        $this->app->alias(NotificationService::class, 'notification');

        $this->app->register(RouteServiceProvider::class);
    }

    protected function databaseIsReady(): bool
    {
        $config = config('database.connections.mysql');

        if (empty($config['database']) || empty($config['username'])) {
            return false;
        }

        try {
            DB::connection()->getPdo();

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
