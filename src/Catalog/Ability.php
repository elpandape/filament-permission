<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Catalog;

use InvalidArgumentException;

final readonly class Ability
{
    public function __construct(public string $name)
    {
        throw_if(mb_trim($name) === '', InvalidArgumentException::class, 'The ability name cannot be empty.');
    }
}
