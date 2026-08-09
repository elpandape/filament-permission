<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Catalog;

use RuntimeException;

final class EntityCollision extends RuntimeException
{
    public static function between(Entity $existing, Entity $incoming): self
    {
        return new self(sprintf(
            'Two entities claim the key [%s]: [%s] and [%s].',
            $existing->key,
            $existing->label,
            $incoming->label,
        ));
    }
}
