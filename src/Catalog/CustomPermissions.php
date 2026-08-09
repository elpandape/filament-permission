<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Catalog;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * `PanelDiscovery::discover()` must run this last: a key naming an already discovered
 * entity reuses that `Entity`, and rebuilding one here raises an `EntityCollision`.
 */
final class CustomPermissions
{
    public static function discover(PermissionCatalog $catalog): void
    {
        $custom = Config::array('filament-permissions.custom');

        foreach ($custom as $key => $abilityNames) {
            self::register($catalog, $key, $abilityNames);
        }
    }

    private static function register(PermissionCatalog $catalog, int|string $key, mixed $abilityNames): void
    {
        try {
            if (! is_string($key)) {
                throw new InvalidArgumentException(sprintf('The custom permission key [%s] must be a string.', $key));
            }

            if (! is_array($abilityNames)) {
                throw new InvalidArgumentException(sprintf('The custom abilities declared for [%s] must be a list of strings.', $key));
            }

            foreach ($abilityNames as $abilityName) {
                if (! is_string($abilityName)) {
                    throw new InvalidArgumentException(sprintf('The custom abilities declared for [%s] must be a list of strings.', $key));
                }
            }

            $entity = $catalog->entities()[$key] ?? new Entity($key, self::label($key), EntityOrigin::Custom);

            /** @var array<int, string> $abilityNames */
            $abilities = array_map(fn (string $name): Ability => new Ability($name), $abilityNames);
        } catch (InvalidArgumentException $invalidArgumentException) {
            if (app()->isProduction()) {
                return;
            }

            throw $invalidArgumentException;
        }

        $catalog->add($entity, ...$abilities);
    }

    private static function label(string $key): string
    {
        return Str::of($key)
            ->explode('/')
            ->filter(fn (string $segment): bool => $segment !== '')
            ->map(fn (string $segment): string => Str::headline($segment))
            ->implode(' / ');
    }
}
