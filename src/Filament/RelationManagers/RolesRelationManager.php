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
 * The roles a record holds, listed wherever that record is administered.
 *
 * It is shipped and not generated because the relationship is spatie's, not the consuming
 * application's: any model with `HasRoles` has `roles()`, and every panel that administers
 * one wants the same table. Register it on the resource that owns the model:
 *
 * ```php
 * public static function getRelations(): array
 * {
 *     return [RolesRelationManager::class];
 * }
 * ```
 *
 * What it may not do is more interesting than what it does. Attaching a role hands over
 * everything in it in one action, so the list of what can be attached is narrowed by the
 * same rule that decides what may be ticked on the roles screen — see `AssignableRole`.
 * Without that, an editor who may grant nothing could hand somebody a role that grants
 * everything, and the whole matrix would be theatre.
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
     * Reading somebody's roles is reading roles: the answer is whatever the roles screen
     * itself would answer, and it is asked through the resource rather than the Gate.
     *
     * The difference matters in a panel that has not written a policy for the role model.
     * Asking the Gate there denies everybody, including whoever the roles screen lets in;
     * asking the resource gives the same answer the screen gives, which in that case is
     * the package's usual «no policy, no question» — the thing the boot guard exists to
     * stop, and not this class's to decide differently.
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
                // What the role actually carries. A name says nothing about reach, and
                // this table is where somebody decides to hand that reach to a person.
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
                    // Narrowed rather than filtered afterwards: a select that offers a role
                    // and then refuses it teaches nothing, and `AttachAction` resolves what
                    // it writes from this same query.
                    ->recordSelectOptionsQuery(fn (Builder $query): Builder => $query->whereIn(
                        (new Role)->getKeyName(),
                        $this->assignableKeys(),
                    ))
                    ->visible(fn (): bool => Gate::allows('update', $this->getOwnerRecord())),
            ])
            ->recordActions([
                // Reading what a role carries without leaving the person's ficha, because
                // that is the question this table raises and the answer is two clicks away
                // otherwise. Only what the role holds is listed: the grid on the role's own
                // screen draws the whole catalogue and marks what is granted, which is the
                // shape for deciding, and this is the shape for being told.
                Action::make('permissions')
                    ->label(trans('filament-permissions::roles.relation.permissions_action'))
                    ->icon($this->icon('permissions_icon', Heroicon::OutlinedKey))
                    // Drawn as an icon: two of these sit beside a role's name, and their
                    // labels are longer than the name they follow. `iconButton()` keeps the
                    // label as the accessible name, and the tooltip puts it back on hover.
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
                    // The roles screen decides who reads a role; this only carries them
                    // there, so it asks the same question rather than a second one.
                    ->visible(fn (Model $record): bool => RoleResource::canView($record)),
                DetachAction::make()
                    ->label(trans('filament-permissions::roles.relation.detach'))
                    // The privileged role is the way back in, and a way back in that can be
                    // taken away from a screen is not one. Everything else may go: taking a
                    // role away only ever narrows what somebody can do.
                    ->visible(fn (Model $record): bool => ! PrivilegedRole::is($this->nameOf($record))
                        && Gate::allows('update', $this->getOwnerRecord())),
            ])
            ->emptyStateHeading(trans('filament-permissions::roles.relation.empty'));
    }

    /**
     * An icon the consuming application may replace, falling back to the package's own.
     *
     * Read with a default rather than from the configuration alone, because a project that
     * published the file before these keys existed has no `relation` block in it: reading
     * that as «no icon» would take the buttons' only visible content away on upgrade.
     */
    private function icon(string $key, Heroicon $fallback): string|BackedEnum
    {
        $icon = Config::get('filament-permissions.relation.'.$key);

        return is_string($icon) || $icon instanceof BackedEnum ? $icon : $fallback;
    }

    /**
     * The keys of every role this editor may hand over.
     *
     * @return array<int, int|string>
     */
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

    /**
     * @return array<int, string>
     */
    private function permissionsOf(Model $record): array
    {
        // Read through the contract rather than off the model: which class a role is comes
        // from spatie's configuration, and the analyser only knows the base model.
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
