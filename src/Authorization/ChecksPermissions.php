<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Authorization;

/**
 * Nothing implements this interface: it narrows `Model` in PHPStan annotations, so an
 * `instanceof` check against it is always false.
 */
interface ChecksPermissions
{
    public function hasPermissionTo(string $permission, ?string $guardName = null): bool;

    public function checkPermissionTo(string $permission, ?string $guardName = null): bool;

    public function hasRole(string $role, ?string $guard = null): bool;
}
