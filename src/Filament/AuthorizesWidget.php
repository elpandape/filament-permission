<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament;

trait AuthorizesWidget
{
    public static function canView(): bool
    {
        return ComponentAuthorization::allows(static::class);
    }
}
