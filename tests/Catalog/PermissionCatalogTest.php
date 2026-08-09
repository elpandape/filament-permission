<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Catalog\EntityCollision;
use ElPandaPe\FilamentPermission\Catalog\EntityOrigin;
use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use ElPandaPe\FilamentPermission\Tests\TestCase;

pest()->extend(TestCase::class);

test('it derives every permission name from its entities and abilities', function (): void {
    $catalog = new PermissionCatalog;
    $catalog->add(new Entity('users', 'Users'), new Ability('viewAny'), new Ability('update'));
    $catalog->add(new Entity('roles', 'Roles'), new Ability('viewAny'));

    expect($catalog->names())->toBe(['users.viewAny', 'users.update', 'roles.viewAny']);
});

test('it answers whether a permission name belongs to the catalog', function (): void {
    $catalog = new PermissionCatalog;
    $catalog->add(new Entity('users', 'Users'), new Ability('update'));

    expect($catalog->has('users.update'))->toBeTrue()
        ->and($catalog->has('users.destroy'))->toBeFalse();
});

test('adding the same entity twice merges its abilities without duplicating them', function (): void {
    $catalog = new PermissionCatalog;
    $catalog->add(new Entity('users', 'Users'), new Ability('view'));
    $catalog->add(new Entity('users', 'Users'), new Ability('view'), new Ability('update'));

    expect($catalog->names())->toBe(['users.view', 'users.update']);
});

test('it throws when two different entities claim the same key', function (): void {
    $catalog = new PermissionCatalog;
    $catalog->add(new Entity('categories', 'Blog categories'), new Ability('view'));
    $catalog->add(new Entity('categories', 'Shop categories'), new Ability('view'));
})->throws(EntityCollision::class, 'Two entities claim the key [categories]: [Blog categories] and [Shop categories].');

test('it exposes the abilities registered for an entity', function (): void {
    $catalog = new PermissionCatalog;
    $catalog->add(new Entity('users', 'Users'), new Ability('view'), new Ability('update'));

    expect(array_map(fn (Ability $a): string => $a->name, $catalog->abilitiesFor('users')))
        ->toBe(['view', 'update'])
        ->and($catalog->abilitiesFor('missing'))->toBeEmpty();
});

test('it exposes the entities registered in the catalog', function (): void {
    $catalog = new PermissionCatalog;
    $users = new Entity('users', 'Users');
    $catalog->add($users, new Ability('view'));

    expect($catalog->entities())->toBe(['users' => $users]);
});

test('it hands back the entities of one origin and nothing else', function (): void {
    $catalog = new PermissionCatalog;
    $catalog->add(new Entity('users', 'Users'), new Ability('view'));
    $catalog->add(new Entity('reports', 'Reports', EntityOrigin::Page), new Ability('view'));
    $catalog->add(new Entity('sales', 'Sales', EntityOrigin::Widget), new Ability('view'));

    expect(array_map(fn (Entity $entity): string => $entity->key, $catalog->entitiesFrom(EntityOrigin::Resource)))
        ->toBe(['users'])
        ->and(array_map(fn (Entity $entity): string => $entity->key, $catalog->entitiesFrom(EntityOrigin::Page)))
        ->toBe(['reports'])
        ->and(array_map(fn (Entity $entity): string => $entity->key, $catalog->entitiesFrom(EntityOrigin::Widget)))
        ->toBe(['sales']);
});

test('an entity nobody placed is treated as a resource of the panel', function (): void {
    expect(new Entity('users', 'Users')->origin)->toBe(EntityOrigin::Resource);
});

test('stamping an origin leaves the key and the label alone', function (): void {
    $stamped = new Entity('users', 'Users')->from(EntityOrigin::Widget);

    expect($stamped->key)->toBe('users')
        ->and($stamped->label)->toBe('Users')
        ->and($stamped->origin)->toBe(EntityOrigin::Widget);
});

test('the discovered catalogue is the one the default panel declares', function (): void {
    expect(PermissionCatalog::discovered()->has('security/users.viewAny'))->toBeTrue();
});
