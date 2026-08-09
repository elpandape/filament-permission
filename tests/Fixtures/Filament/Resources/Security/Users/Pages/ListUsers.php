<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users\Pages;

use ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users\UserResource;
use Filament\Resources\Pages\ListRecords;

final class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;
}
