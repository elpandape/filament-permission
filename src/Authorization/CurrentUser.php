<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Authorization;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class CurrentUser
{
    public static function holdsPermission(string $permission): bool
    {
        /** @var (Model&ChecksPermissions)|null $user */
        $user = self::holder();

        return $user?->checkPermissionTo($permission) ?? false;
    }

    public static function holdsRole(string $role): bool
    {
        /** @var (Model&ChecksPermissions)|null $user */
        $user = self::holder();

        return $user?->hasRole($role) ?? false;
    }

    private static function holder(): ?Model
    {
        $user = Auth::user();

        return $user instanceof Model ? $user : null;
    }
}
