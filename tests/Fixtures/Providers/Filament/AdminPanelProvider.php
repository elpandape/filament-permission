<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Tests\Fixtures\Providers\Filament;

use ElPandaPe\FilamentPermission\Filament\FilamentPermissionPlugin;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users\UserResource;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

/**
 * `->resources()` has to come before `->plugin()`: `Panel::plugin()` runs the plugin's
 * `register()` on the spot, appending `RoleResource`, and the catalogue keeps that insertion
 * order — `EditRoleTest` compares form state with `security/users` ahead of `security/roles`.
 */
final class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->authGuard('web')
            ->resources([UserResource::class])
            ->pages([Dashboard::class])
            ->plugin(FilamentPermissionPlugin::make());
    }
}
