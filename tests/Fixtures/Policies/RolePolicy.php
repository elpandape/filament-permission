<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Tests\Fixtures\Policies;

use ElPandaPe\FilamentPermission\Authorization\ResourcePolicy;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Catalog\EntityOrigin;

final class RolePolicy extends ResourcePolicy
{
    protected function entity(): Entity
    {
        return new Entity('security/roles', 'Roles', EntityOrigin::Resource);
    }
}
