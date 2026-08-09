<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament;

use ElPandaPe\FilamentPermission\Filament\Resources\Roles\RoleResource;
use Filament\Contracts\Plugin;
use Filament\Panel;

final class FilamentPermissionPlugin implements Plugin
{
    public static function make(): static
    {
        return app(self::class);
    }

    public function getId(): string
    {
        return 'filament-permission';
    }

    /** Filament only discovers components under `app/`, so package resources must be registered here. */
    public function register(Panel $panel): void
    {
        $panel->resources([RoleResource::class]);
    }

    public function boot(Panel $panel): void
    {
        new PanelGuard($panel)->enforce();
    }
}
