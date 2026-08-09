<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Catalog;

use Closure;
use Illuminate\Support\Facades\Config;
use UnexpectedValueException;

final class PermissionKey
{
    public static function for(Entity $entity, Ability $ability): string
    {
        $custom = Config::get('filament-permissions.key');

        if ($custom instanceof Closure) {
            $key = $custom($entity->key, $ability->name);

            throw_unless(is_string($key), UnexpectedValueException::class, 'The [filament-permissions.key] closure must return a string.');

            return $key;
        }

        return $entity->key.'.'.$ability->name;
    }
}
