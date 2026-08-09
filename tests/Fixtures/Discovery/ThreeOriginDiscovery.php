<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Tests\Fixtures\Discovery;

use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Catalog\EntityOrigin;
use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use ElPandaPe\FilamentPermission\Contracts\DiscoversPermissions;

final class ThreeOriginDiscovery implements DiscoversPermissions
{
    public function discover(PermissionCatalog $catalog): void
    {
        $catalog->add(new Entity('shop/orders', 'Orders'), new Ability('viewAny'), new Ability('update'));
        $catalog->add(new Entity('reports', 'Reports', EntityOrigin::Page), new Ability('view'));
        $catalog->add(new Entity('sales-chart', 'Sales chart', EntityOrigin::Widget), new Ability('view'));
    }
}
