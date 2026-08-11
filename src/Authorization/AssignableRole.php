<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Authorization;

use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use Spatie\Permission\Contracts\Role as RoleContract;

/**
 * Whether the editor may hand a whole role to somebody.
 *
 * A role is assignable only when every permission in it is one `GrantablePermissions`
 * would offer: otherwise an editor who may grant nothing could hand out everything.
 *
 * The privileged role is refused whatever the editor holds. It is the way back in, and
 * that is handed over from the command line rather than from a screen.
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
