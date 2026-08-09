<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission;

use ElPandaPe\FilamentPermission\Commands\SyncPermissionsCommand;
use ElPandaPe\FilamentPermission\Contracts\LocatesDiscovery;
use ElPandaPe\FilamentPermission\Filament\Commands\MakePermissionPolicyCommand;
use ElPandaPe\FilamentPermission\Filament\PanelDiscoveryLocator;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\ServiceProvider;

final class FilamentPermissionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/filament-permissions.php', 'filament-permissions');

        $this->app->bind(LocatesDiscovery::class, PanelDiscoveryLocator::class);
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'filament-permissions');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'filament-permissions');

        $this->registerStylesheet();

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/filament-permissions.php' => config_path('filament-permissions.php'),
            ], 'filament-permissions-config');

            $this->publishes([
                __DIR__.'/../resources/lang' => lang_path('vendor/filament-permissions'),
            ], 'filament-permissions-translations');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/filament-permissions'),
            ], 'filament-permissions-views');

            $this->commands([
                SyncPermissionsCommand::class,
                MakePermissionPolicyCommand::class,
            ]);
        }
    }

    /** The panel must have run `filament:assets`, or the role screen renders unstyled. */
    private function registerStylesheet(): void
    {
        FilamentAsset::register([
            Css::make('filament-permission', __DIR__.'/../resources/css/filament-permission.css'),
        ], 'elpandape/filament-permission');
    }
}
