<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Authorization;

use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;

/**
 * What the editor may hand to somebody else: the catalogue narrowed to what they hold, widened to
 * all of it when they hold `grants.unrestricted`, and narrowed again by `grants.reserved`.
 */
final class GrantablePermissions
{
    /** @return array<string, string> */
    public static function from(PermissionCatalog $catalog): array
    {
        $names = $catalog->names();

        $held = array_values(array_filter($names, CurrentUser::holdsPermission(...)));

        $offered = self::unrestricted() ? $names : $held;

        $reserved = self::reserved();

        // The reserved names come off last on purpose: subtract them before the widening and a
        // holder of `grants.unrestricted` takes them straight back.
        $grantable = array_values(array_filter(
            $offered,
            static fn (string $name): bool => ! Str::is($reserved, $name) || in_array($name, $held, strict: true),
        ));

        return array_combine($grantable, $grantable);
    }

    private static function unrestricted(): bool
    {
        $permission = Config::get('filament-permissions.grants.unrestricted');

        return is_string($permission) && CurrentUser::holdsPermission($permission);
    }

    /**
     * `Config::array()` throws on a mangled group; `Config::get()` narrowed by hand reserves
     * nothing instead, which only ever widens a holder of the lift.
     *
     * @return array<int, string>
     */
    private static function reserved(): array
    {
        $patterns = Config::get('filament-permissions.grants.reserved');

        if (! is_array($patterns)) {
            return [];
        }

        return array_values(array_filter($patterns, is_string(...)));
    }
}
