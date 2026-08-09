<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Contracts;

use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;

interface DiscoversPermissions
{
    public function discover(PermissionCatalog $catalog): void;
}
