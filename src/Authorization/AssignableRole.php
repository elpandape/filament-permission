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
 * The privileged role answers to a rule of its own — see below.
 */
final class AssignableRole
{
    public static function is(RoleContract $role): bool
    {
        /** @var string $name */
        $name = $role->getAttribute('name');

        // Only a holder hands on the privileged role. Refusing it to everybody protected
        // nothing — a super admin can grant a role the whole catalogue and hand that over
        // instead — while refusing it to non-holders is the whole point, and this does not
        // leak through `grants.unrestricted` the way the general rule would.
        if (PrivilegedRole::is($name)) {
            return CurrentUser::holdsRole($name);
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
