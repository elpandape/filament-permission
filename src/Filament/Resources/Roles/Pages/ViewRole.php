<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament\Resources\Roles\Pages;

use ElPandaPe\FilamentPermission\Authorization\EditableRole;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\RoleResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Spatie\Permission\Models\Role;

final class ViewRole extends ViewRecord
{
    protected static string $resource = RoleResource::class;

    /**
     * A URL-only `Action`, never an `EditAction`: an `EditAction` brings its own
     * `$record->update($data)` that runs on mount, past `EditRole`'s guards.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit')
                ->label(trans('filament-permissions::roles.actions.edit'))
                ->url(fn (Role $record): string => RoleResource::getUrl('edit', ['record' => $record]))
                ->visible(fn (Role $record): bool => EditableRole::is($record->name)),
        ];
    }
}
