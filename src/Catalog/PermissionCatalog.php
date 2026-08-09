<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Catalog;

use ElPandaPe\FilamentPermission\Contracts\LocatesDiscovery;

final class PermissionCatalog
{
    /** @var array<string, Entity> */
    private array $entities = [];

    /** @var array<string, array<string, Ability>> */
    private array $abilities = [];

    public static function discovered(): self
    {
        $catalog = new self;

        app(LocatesDiscovery::class)->locate(null)->discover($catalog);

        return $catalog;
    }

    public function add(Entity $entity, Ability ...$abilities): void
    {
        $existing = $this->entities[$entity->key] ?? null;

        if ($existing instanceof Entity && $existing->label !== $entity->label) {
            throw EntityCollision::between($existing, $entity);
        }

        $this->entities[$entity->key] = $entity;

        foreach ($abilities as $ability) {
            $this->abilities[$entity->key][$ability->name] = $ability;
        }
    }

    /** @return array<int, string> */
    public function names(): array
    {
        $names = [];

        foreach ($this->entities as $key => $entity) {
            foreach ($this->abilities[$key] ?? [] as $ability) {
                $names[] = PermissionKey::for($entity, $ability);
            }
        }

        return $names;
    }

    public function has(string $name): bool
    {
        return in_array($name, $this->names(), strict: true);
    }

    /** @return array<string, Entity> */
    public function entities(): array
    {
        return $this->entities;
    }

    /** @return array<int, Entity> */
    public function entitiesFrom(EntityOrigin $origin): array
    {
        return array_values(array_filter(
            $this->entities,
            fn (Entity $entity): bool => $entity->origin === $origin,
        ));
    }

    /** @return array<int, Ability> */
    public function abilitiesFor(string $entityKey): array
    {
        return array_values($this->abilities[$entityKey] ?? []);
    }
}
