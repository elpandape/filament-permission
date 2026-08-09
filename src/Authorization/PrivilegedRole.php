<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Authorization;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

final class PrivilegedRole
{
    public static function name(): ?string
    {
        if (! Config::boolean('filament-permissions.super_admin.enabled')) {
            return null;
        }

        $name = Config::get('filament-permissions.super_admin.role');

        return is_string($name) ? $name : null;
    }

    /** Role names are stored case-sensitively: an unfolded comparison leaves other spellings unguarded. */
    public static function is(string $role): bool
    {
        $name = self::name();

        return $name !== null && Str::lower($role) === Str::lower($name);
    }

    public static function sync(PermissionRegistrar $registrar): void
    {
        $name = self::name();

        if ($name === null) {
            return;
        }

        /** @var class-string<\Spatie\Permission\Models\Role> $roleClass */
        $roleClass = $registrar->getRoleClass();

        $role = $roleClass::query()->where('name', $name)->first();

        if ($role === null) {
            return;
        }

        /** @var class-string<\Spatie\Permission\Models\Permission> $permissionClass */
        $permissionClass = $registrar->getPermissionClass();

        // Must run before the write: permissions inserted through the query builder fire no
        // Eloquent event, so the registrar's cache stays stale and `syncPermissions()` throws
        // `PermissionDoesNotExist` for rows that exist.
        $registrar->forgetCachedPermissions();

        // With `events_enabled` off, `syncPermissions()` detaches every permission before
        // reattaching, leaving the role with none in between.
        DB::transaction(function () use ($role, $permissionClass): void {
            $role->syncPermissions($permissionClass::query()->pluck('id')->all());
        });
    }
}
