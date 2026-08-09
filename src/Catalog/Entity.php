<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Catalog;

use InvalidArgumentException;

/**
 * Livewire splits the role form's `permissions.<key>` state path on dots: a dotted key
 * stops matching the flat array that fills the form, and saving the role without touching
 * it clears every permission it had.
 */
final readonly class Entity
{
    public function __construct(
        public string $key,
        public string $label,
        public EntityOrigin $origin = EntityOrigin::Resource,
    ) {
        throw_if(mb_trim($key) === '', InvalidArgumentException::class, 'The entity key cannot be empty.');
        throw_if(str_contains($key, '.'), InvalidArgumentException::class, sprintf('The entity key [%s] cannot contain a dot.', $key));
    }

    public function from(EntityOrigin $origin): self
    {
        return new self($this->key, $this->label, $origin);
    }
}
