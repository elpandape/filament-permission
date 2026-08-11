<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users\Pages;

use ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users\UserResource;
use Filament\Resources\Pages\EditRecord;

final class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;
}
