<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Contracts;

use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\Entity;

interface DefinesPermissions
{
    public static function permissionEntity(): Entity;

    /** @return array<int, Ability> */
    public static function permissionAbilities(): array;
}
