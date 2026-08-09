<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Authorization;

use Illuminate\Support\Arr;

/**
 * Filament validates none of the submitted permission state, so a write that skips these
 * methods grants whatever the browser sent.
 */
final class PermissionGrant
{
    /** @return array<int, string> */
    public static function submitted(mixed $state): array
    {
        if (! is_array($state)) {
            return [];
        }

        return array_values(array_filter(Arr::flatten($state), is_string(...)));
    }

    /**
     * @param  array<int, string>  $offered
     * @param  array<int, string>  $submitted
     * @param  array<int, string>  $held
     * @return array<int, string>
     */
    public static function reconcile(array $offered, array $submitted, array $held): array
    {
        return array_merge(
            array_values(array_diff($held, $offered)),
            array_values(array_intersect($submitted, $offered)),
        );
    }
}
