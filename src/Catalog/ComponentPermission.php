<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Catalog;

use ElPandaPe\FilamentPermission\Contracts\DefinesPermissions;
use Illuminate\Support\Str;

final class ComponentPermission
{
    /**
     * Only an anonymous class carries a dot in its basename, and `Entity` refuses one.
     *
     * @param  class-string  $component
     */
    public static function entity(string $component): Entity
    {
        if (is_a($component, DefinesPermissions::class, allow_string: true)) {
            return $component::permissionEntity();
        }

        return new Entity(
            Str::of(class_basename($component))->kebab()->replace('.', '-')->value(),
            self::label($component),
        );
    }

    /**
     * @param  class-string  $component
     * @return array<int, Ability>
     */
    public static function abilities(string $component): array
    {
        if (is_a($component, DefinesPermissions::class, allow_string: true)) {
            return $component::permissionAbilities();
        }

        return [new Ability('view')];
    }

    /** @param  class-string  $component */
    private static function label(string $component): string
    {
        return Str::of($component)
            ->explode('\\')
            ->map(fn (string $segment): string => Str::headline($segment))
            ->implode(' / ');
    }
}
