<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament\Resources\Roles\Pages;

use ElPandaPe\FilamentPermission\Filament\Resources\Roles\RoleResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

final class ListRoles extends ListRecords
{
    protected static string $resource = RoleResource::class;

    /**
     * A link, never a `CreateAction`: a `CreateAction` mounts from the server even while
     * rendering as a link and runs its own `create($data)` instead of
     * `CreateRole::handleRecordCreation()`, so `PermissionGrant::reconcile()` never runs.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label(trans('filament-permissions::roles.actions.create_role'))
                ->url(fn (): string => RoleResource::getUrl('create')),
        ];
    }
}
