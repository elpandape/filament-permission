<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Tests\Fixtures\Discovery;

use ElPandaPe\FilamentPermission\Contracts\DiscoversPermissions;
use ElPandaPe\FilamentPermission\Contracts\LocatesDiscovery;

final class ThreeOriginLocator implements LocatesDiscovery
{
    public function locate(?string $identifier): DiscoversPermissions
    {
        return new ThreeOriginDiscovery;
    }
}
