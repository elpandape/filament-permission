<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Authorization;

final class EditableRole
{
    public static function is(string $role): bool
    {
        return ! PrivilegedRole::is($role)
            && ! CurrentUser::holdsRole($role);
    }
}
