<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament\RelationManagers;

use BackedEnum;
use ElPandaPe\FilamentPermission\Authorization\AssignableRole;
use ElPandaPe\FilamentPermission\Authorization\PrivilegedRole;
use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\RoleResource;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Schemas\PermissionMatrixRender;
use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Contracts\Role as RoleContract;
use Spatie\Permission\Models\Role;

/**
 * The roles a record holds. Register it in the owning resource's `getRelations()`.
 *
 * Attaching hands over every permission in the role at once, so what can be attached is
 * narrowed by `AssignableRole` — the same rule the roles screen applies to one checkbox.
 */
class RolesRelationManager extends RelationManager
{
    protected static string $relationship = 'roles';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return trans('filament-permissions::roles.relation.title');
    }

    /**
     * Asked of the resource, not the Gate: without a policy for the role model the Gate
     * denies everybody, including whoever the roles screen itself lets in.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return RoleResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label(trans('filament-permissions::roles.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('guard_name')
                    ->label(trans('filament-permissions::roles.fields.guard'))
                    ->badge()
                    ->color('gray')
                    ->toggleable(),
                TextColumn::make('permissions_count')
                    ->label(trans('filament-permissions::roles.relation.permissions'))
                    ->counts('permissions')
                    ->badge()
                    ->color('gray'),
            ])
            ->defaultSort('name')
            ->headerActions([
                AttachAction::make()
                    ->label(trans('filament-permissions::roles.relation.attach'))
                    ->modalHeading(trans('filament-permissions::roles.relation.attach_heading'))
                    ->attachAnother(false)
                    ->recordSelect(fn (Select $select): Select => $select
                        ->label(trans('filament-permissions::roles.resource.model_label'))
                        ->helperText(trans('filament-permissions::roles.relation.attach_note')))
                    // Narrowed here because `AttachAction` writes what this query offers.
                    ->recordSelectOptionsQuery(fn (Builder $query): Builder => $query->whereIn(
                        (new Role)->getKeyName(),
                        $this->assignableKeys(),
                    ))
                    ->visible(fn (): bool => Gate::allows('update', $this->getOwnerRecord())),
            ])
            ->recordActions([
                Action::make('permissions')
                    ->label(trans('filament-permissions::roles.relation.permissions_action'))
                    ->icon($this->icon('permissions_icon', Heroicon::OutlinedKey))
                    // Icon only: the label is longer than the role name it sits beside.
                    // `iconButton()` keeps it as the accessible name; the tooltip shows it.
                    ->iconButton()
                    ->tooltip(trans('filament-permissions::roles.relation.permissions_action'))
                    ->color('gray')
                    ->modalHeading(fn (Model $record): string => trans('filament-permissions::roles.relation.permissions_heading', ['role' => $this->nameOf($record)]))
                    ->modalContent(fn (Model $record): Htmlable => PermissionMatrixRender::rolePermissions(
                        PermissionCatalog::discovered(),
                        $this->permissionsOf($record),
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(trans('filament-permissions::roles.relation.close')),
                Action::make('view')
                    ->label(trans('filament-permissions::roles.relation.view'))
                    ->icon($this->icon('view_icon', Heroicon::OutlinedEye))
                    ->iconButton()
                    ->tooltip(trans('filament-permissions::roles.relation.view'))
                    ->color('gray')
                    ->url(fn (Model $record): string => RoleResource::getUrl('view', ['record' => $record]))
                    ->visible(fn (Model $record): bool => RoleResource::canView($record)),
                DetachAction::make()
                    ->label(trans('filament-permissions::roles.relation.detach'))
                    // Taking a role back is the same trust as handing it over, so it asks
                    // the same question — except for the last holder of the privileged
                    // role, which nobody may remove: that leaves a panel where nothing can
                    // be handed out at all.
                    ->visible(fn (Model $record): bool => Gate::allows('update', $this->getOwnerRecord())
                        && $this->assignable($record)
                        && ! PrivilegedRole::isLastHolder($this->getOwnerRecord(), $this->nameOf($record))),
            ])
            ->emptyStateHeading(trans('filament-permissions::roles.relation.empty'));
    }

    /**
     * Falls back to the package's own: a configuration published before these keys existed
     * has no `relation` block, and reading that as «no icon» would empty the buttons.
     */
    private function icon(string $key, Heroicon $fallback): string|BackedEnum
    {
        $icon = Config::get('filament-permissions.relation.'.$key);

        return is_string($icon) || $icon instanceof BackedEnum ? $icon : $fallback;
    }

    private function assignable(Model $record): bool
    {
        /** @var RoleContract&Model $role */
        $role = $record;

        return AssignableRole::is($role);
    }

    /** @return array<int, int|string> */
    private function assignableKeys(): array
    {
        $keys = [];

        foreach (Role::query()->with('permissions')->get() as $role) {
            /** @var RoleContract&Model $role */
            if (! AssignableRole::is($role)) {
                continue;
            }

            /** @var int|string $key */
            $key = $role->getKey();

            $keys[] = $key;
        }

        return $keys;
    }

    /** @return array<int, string> */
    private function permissionsOf(Model $record): array
    {
        // Through the contract: which class a role is comes from spatie's configuration.
        /** @var RoleContract&Model $role */
        $role = $record;

        /** @var array<int, string> $names */
        $names = $role->permissions()->pluck('name')->all();

        return $names;
    }

    private function nameOf(Model $record): string
    {
        /** @var string $name */
        $name = $record->getAttribute('name');

        return $name;
    }
}
