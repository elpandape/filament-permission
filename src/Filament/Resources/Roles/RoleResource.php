<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament\Resources\Roles;

use BackedEnum;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Pages\CreateRole;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Pages\EditRole;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Pages\ListRoles;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Pages\ViewRole;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Schemas\RoleForm;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Schemas\RoleInfolist;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Tables\RolesTable;
use Filament\Panel;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Config;
use Spatie\Permission\Models\Role;
use UnitEnum;

final class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static ?string $slug = 'security/roles';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return trans('filament-permissions::roles.resource.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return trans('filament-permissions::roles.resource.plural_model_label');
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        $icon = Config::get('filament-permissions.navigation.icon');

        if (is_string($icon) || $icon instanceof BackedEnum) {
            return $icon;
        }

        return null;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        $group = Config::get('filament-permissions.navigation.group');

        if (is_string($group) || $group instanceof UnitEnum) {
            return $group;
        }

        return null;
    }

    public static function getNavigationSort(): ?int
    {
        $sort = Config::get('filament-permissions.navigation.sort');

        if (is_int($sort)) {
            return $sort;
        }

        return null;
    }

    /** The slug is the key of this Resource's permissions: moving it renames them all. */
    public static function getSlug(?Panel $panel = null): string
    {
        $slug = Config::get('filament-permissions.navigation.slug');

        if (is_string($slug)) {
            return $slug;
        }

        return parent::getSlug($panel);
    }

    public static function form(Schema $schema): Schema
    {
        return RoleForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return RoleInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RolesTable::configure($table);
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'view' => ViewRole::route('/{record}'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
