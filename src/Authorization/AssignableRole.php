<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Authorization;

use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use Spatie\Permission\Contracts\Role as RoleContract;

/**
 * Whether the editor may hand a whole role to somebody.
 *
 * Handing over a role hands over everything in it at once, which makes this the widest
 * door in the package: `GrantablePermissions` decides what may be ticked one box at a
 * time, and without the same rule here an editor who may grant nothing at all could hand
 * out a role that grants everything. So a role is assignable only when every permission it
 * holds is one the editor could have ticked themselves.
 *
 * The privileged role is refused whatever it holds. Its permissions are synced to it on
 * every run, so an editor who happened to hold the catalogue entire would otherwise be
 * able to pass on the way back in — and the point of a way back in is that it is handed
 * over deliberately, from the command line, and not from a screen.
 */
final class AssignableRole
{
    public static function is(RoleContract $role): bool
    {
        /** @var string $name */
        $name = $role->getAttribute('name');

        if (PrivilegedRole::is($name)) {
            return false;
        }

        $grantable = GrantablePermissions::from(PermissionCatalog::discovered());

        return array_all(self::permissionsOf($role), fn (string $permission): bool => array_key_exists($permission, $grantable));
    }

    /**
     * @return array<int, string>
     */
    private static function permissionsOf(RoleContract $role): array
    {
        /** @var array<int, string> $names */
        $names = $role->permissions()->pluck('name')->all();

        return $names;
    }
}
