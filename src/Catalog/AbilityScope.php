<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Catalog;

use Illuminate\Support\Facades\Config;

enum AbilityScope: string
{
    case Read = 'read';

    case Write = 'write';

    case Remove = 'remove';

    case Destroy = 'destroy';

    case Other = 'other';

    private const array SHIPPED = [
        'viewAny' => self::Read,
        'view' => self::Read,
        'create' => self::Write,
        'update' => self::Write,
        'reorder' => self::Write,
        'replicate' => self::Write,
        'restore' => self::Write,
        'restoreAny' => self::Write,
        'delete' => self::Remove,
        'deleteAny' => self::Remove,
        'forceDelete' => self::Destroy,
        'forceDeleteAny' => self::Destroy,
    ];

    /** @return array<int, self> */
    public static function ordered(): array
    {
        return [self::Read, self::Write, self::Remove, self::Destroy, self::Other];
    }

    public static function for(string $ability): self
    {
        return self::configured($ability)
            ?? self::SHIPPED[$ability]
            ?? self::Other;
    }

    /**
     * `Config::array()` throws on a mangled group; `Config::get()` narrowed by hand falls
     * through to the shipped table instead.
     */
    private static function configured(string $ability): ?self
    {
        $scopes = Config::get('filament-permissions.scopes');

        if (! is_array($scopes)) {
            return null;
        }

        $scope = $scopes[$ability] ?? null;

        return is_string($scope) ? self::tryFrom($scope) : null;
    }
}
