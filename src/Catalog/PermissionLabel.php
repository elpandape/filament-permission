<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Catalog;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;

final class PermissionLabel
{
    /**
     * Listed rather than derived from the `Any` suffix, which would also catch `viewAny`:
     * that one lists records, it does not act on them.
     */
    private const array BULK = ['deleteAny', 'restoreAny', 'forceDeleteAny'];

    public static function ability(string $ability): string
    {
        return self::configured('abilities', $ability)
            ?? self::translated('abilities', $ability)
            ?? Str::headline($ability);
    }

    public static function abilityShort(string $ability): string
    {
        return self::configured('abilities_short', $ability)
            ?? self::translated('abilities_short', $ability)
            ?? self::ability($ability);
    }

    public static function abilityIsBulk(string $ability): bool
    {
        return in_array($ability, self::BULK, strict: true);
    }

    public static function origin(EntityOrigin $origin): string
    {
        return self::configured('origins', $origin->value)
            ?? self::translated('origins', $origin->value)
            ?? Str::headline($origin->value);
    }

    public static function scope(AbilityScope $scope): string
    {
        return self::configured('scopes', $scope->value)
            ?? self::translated('scopes', $scope->value)
            ?? Str::headline($scope->value);
    }

    public static function scopeCaption(AbilityScope $scope): string
    {
        return self::translated('scope_captions', $scope->value) ?? '';
    }

    /** `Config::array()` throws on a mangled group; narrowing by hand falls through instead. */
    private static function configured(string $group, string $key): ?string
    {
        $labels = Config::get('filament-permissions.labels.'.$group);

        if (! is_array($labels)) {
            return null;
        }

        $label = $labels[$key] ?? null;

        return is_string($label) ? $label : null;
    }

    /** `trans()` returns the key itself when no translation names it. */
    private static function translated(string $group, string $key): ?string
    {
        $translationKey = 'filament-permissions::roles.'.$group.'.'.$key;

        /** @var string|array<array-key, string> $value */
        $value = trans($translationKey);

        return is_string($value) && $value !== $translationKey ? $value : null;
    }
}
