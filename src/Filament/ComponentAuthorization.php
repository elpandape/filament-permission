<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament;

use ElPandaPe\FilamentPermission\Authorization\ChecksPermissions;
use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\ComponentPermission;
use ElPandaPe\FilamentPermission\Catalog\PermissionKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Traits\HasRoles;

final class ComponentAuthorization
{
    /** @param  class-string  $component */
    public static function allows(string $component): bool
    {
        $user = Auth::user();

        if (! $user instanceof Model) {
            return false;
        }

        if (! in_array(HasRoles::class, class_uses_recursive($user), strict: true)) {
            return false;
        }

        try {
            $permissions = self::permissionsFor($component);
        } catch (InvalidArgumentException $invalidArgumentException) {
            if (app()->isProduction()) {
                return false;
            }

            throw $invalidArgumentException;
        }

        foreach ($permissions as $permission) {
            /** @var Model&ChecksPermissions $user */
            try {
                if ($user->hasPermissionTo($permission)) {
                    return true;
                }
            } catch (PermissionDoesNotExist $permissionDoesNotExist) {
                if (app()->isProduction()) {
                    continue;
                }

                throw $permissionDoesNotExist;
            }
        }

        return false;
    }

    /**
     * @param  class-string  $component
     * @return array<int, string>
     *
     * @throws InvalidArgumentException when the component declares an entity or an ability it cannot have
     */
    private static function permissionsFor(string $component): array
    {
        $entity = ComponentPermission::entity($component);

        return array_map(
            fn (Ability $ability): string => PermissionKey::for($entity, $ability),
            ComponentPermission::abilities($component),
        );
    }
}
