<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users;

use ElPandaPe\FilamentPermission\Filament\Forms\RolesField;
use ElPandaPe\FilamentPermission\Filament\RelationManagers\RolesRelationManager;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users\Pages\EditUser;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users\Pages\ListUsers;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Models\Security\User;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;

final class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'security/users';

    protected static ?string $breadcrumb = 'Users';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name'), RolesField::make()]);
    }

    /** @return array<int, class-string> */
    public static function getRelations(): array
    {
        return [RolesRelationManager::class];
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
