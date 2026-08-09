<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Catalog\PermissionKey;
use ElPandaPe\FilamentPermission\Tests\TestCase;

pest()->extend(TestCase::class);

test('it puts the entity first, separated by a dot', function (): void {
    $key = PermissionKey::for(new Entity('users', 'Users'), new Ability('update'));

    expect($key)->toBe('users.update');
});

test('a custom closure replaces the default format', function (): void {
    config()->set('filament-permissions.key', fn (string $entity, string $ability): string => "{$ability}:{$entity}");

    $key = PermissionKey::for(new Entity('users', 'Users'), new Ability('viewAny'));

    expect($key)->toBe('viewAny:users');
});

test('it rejects an empty entity key', function (): void {
    new Entity('', 'Empty');
})->throws(InvalidArgumentException::class, 'The entity key cannot be empty.');

test('it rejects an empty ability name', function (): void {
    new Ability('');
})->throws(InvalidArgumentException::class, 'The ability name cannot be empty.');

test('it rejects an entity key carrying the separator it would be split on', function (): void {
    new Entity('shop.orders', 'Orders');
})->throws(InvalidArgumentException::class, 'The entity key [shop.orders] cannot contain a dot.');

test('a custom closure that does not return a string is rejected', function (): void {
    config()->set('filament-permissions.key', fn (string $entity, string $ability): int => 0);

    PermissionKey::for(new Entity('users', 'Users'), new Ability('view'));
})->throws(UnexpectedValueException::class, 'The [filament-permissions.key] closure must return a string.');
