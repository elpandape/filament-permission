<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament\Resources\Roles\Tables;

use ElPandaPe\FilamentPermission\Authorization\EditableRole;
use ElPandaPe\FilamentPermission\Authorization\PermissionGrant;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\RoleResource;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Schemas\RoleForm;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;

final class RolesTable
{
    /**
     * No bulk actions and no `EditAction`: bulk actions never evaluate the per-record guards
     * below, and a table `EditAction` mounts from the server even when rendered as a link,
     * running its own `$record->update($data)` past `EditRole`'s guards.
     */
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(trans('filament-permissions::roles.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('permissions_count')
                    ->label(trans('filament-permissions::roles.fields.permissions_count'))
                    ->counts('permissions'),
                TextColumn::make('created_at')
                    ->label(trans('filament-permissions::roles.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->modifyQueryUsing(self::withPermissions(...))
            ->recordUrl(self::viewUrl(...))
            ->recordActions([
                DeleteAction::make()->hidden(fn (Role $record): bool => ! self::isDeletable($record)),
            ]);
    }

    /**
     * `isDeletable()` reads every row's permissions; without this the table lazy loads once
     * per row, since the count column's `counts()` aggregates without bringing the names.
     *
     * @param  Builder<Role>  $query
     * @return Builder<Role>
     */
    private static function withPermissions(Builder $query): Builder
    {
        return $query->with('permissions');
    }

    /**
     * Narrower than the row link Filament builds by default, which walks `view` and then
     * `edit` and only returns `null` once both refuse (`ListRecords::table()`): with a policy
     * denying `view`, the default emits the edit URL.
     */
    private static function viewUrl(Role $record): ?string
    {
        if (! RoleResource::canView($record)) {
            return null;
        }

        return RoleResource::getUrl('view', ['record' => $record]);
    }

    /**
     * `hidden()` is the guard: `CanBeDisabled::isDisabled()` returns true for a hidden
     * action, and `mountAction()` and `callMountedAction()` both refuse to run a disabled
     * one, so this survives a hand-made Livewire payload.
     */
    private static function isDeletable(Role $record): bool
    {
        if (! EditableRole::is($record->name)) {
            return false;
        }

        /** @var array<int, string> $held */
        $held = $record->permissions->pluck('name')->all();

        return PermissionGrant::reconcile(array_keys(RoleForm::grantable()), [], $held) === [];
    }
}
