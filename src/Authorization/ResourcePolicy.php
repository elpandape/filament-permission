<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Authorization;

use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Catalog\PermissionKey;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

abstract class ResourcePolicy
{
    abstract protected function entity(): Entity;

    public function viewAny(Model $user): bool
    {
        return $this->allows($user, 'viewAny');
    }

    public function view(Model $user, Model $record): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(Model $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(Model $user, Model $record): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(Model $user, Model $record): bool
    {
        return $this->allows($user, 'delete');
    }

    public function deleteAny(Model $user): bool
    {
        return $this->allows($user, 'deleteAny');
    }

    public function restore(Model $user, Model $record): bool
    {
        return $this->allows($user, 'restore');
    }

    public function restoreAny(Model $user): bool
    {
        return $this->allows($user, 'restoreAny');
    }

    public function forceDelete(Model $user, Model $record): bool
    {
        return $this->allows($user, 'forceDelete');
    }

    public function forceDeleteAny(Model $user): bool
    {
        return $this->allows($user, 'forceDeleteAny');
    }

    public function reorder(Model $user): bool
    {
        return $this->allows($user, 'reorder');
    }

    public function replicate(Model $user, Model $record): bool
    {
        return $this->allows($user, 'replicate');
    }

    protected function allows(Model $user, string $ability): bool
    {
        $permission = PermissionKey::for($this->entity(), new Ability($ability));

        /** @var Model&ChecksPermissions $user */
        try {
            return $user->hasPermissionTo($permission);
        } catch (PermissionDoesNotExist $permissionDoesNotExist) {
            if (app()->isProduction()) {
                return false;
            }

            throw $permissionDoesNotExist;
        }
    }
}
