<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament;

use RuntimeException;

final class UndeclaredComponent extends RuntimeException
{
    /** @param  array<int, class-string>  $components */
    public static function for(array $components): self
    {
        $list = implode(', ', array_map(
            fn (string $component): string => sprintf('[%s]', $component),
            $components,
        ));

        return new self(sprintf(
            'No permission declared: %s. Compose AuthorizesPage or AuthorizesWidget, implement DefinesPermissions, or exclude it in filament-permissions.discovery.exclude.',
            $list,
        ));
    }
}
