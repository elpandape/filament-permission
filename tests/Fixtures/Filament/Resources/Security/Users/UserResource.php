<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users;

use ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users\Pages\ListUsers;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Models\Security\User;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;

final class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'security/users';

    protected static ?string $breadcrumb = 'Users';

    protected static ?string $recordTitleAttribute = 'name';

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return ['index' => ListUsers::route('/')];
    }
}
