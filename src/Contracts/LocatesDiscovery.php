<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Contracts;

interface LocatesDiscovery
{
    /** @throws DiscoveryNotFound */
    public function locate(?string $identifier): DiscoversPermissions;
}
