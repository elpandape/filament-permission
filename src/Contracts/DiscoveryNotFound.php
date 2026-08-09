<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Contracts;

use RuntimeException;

final class DiscoveryNotFound extends RuntimeException
{
    private function __construct(public readonly string $identifier)
    {
        parent::__construct(sprintf('No discovery source is registered for [%s].', $identifier));
    }

    public static function forIdentifier(string $identifier): self
    {
        return new self($identifier);
    }
}
