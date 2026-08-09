<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament;

trait AuthorizesPage
{
    /** @param  array<string, mixed>  $parameters */
    public static function canAccess(array $parameters = []): bool
    {
        return ComponentAuthorization::allows(static::class);
    }
}
