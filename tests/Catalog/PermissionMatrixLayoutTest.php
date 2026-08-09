<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Catalog\EntityOrigin;
use ElPandaPe\FilamentPermission\Catalog\PermissionMatrixLayout;
use ElPandaPe\FilamentPermission\Tests\TestCase;

pest()->extend(TestCase::class);

test('the collapse threshold is six cards', function (): void {
    expect(PermissionMatrixLayout::COLLAPSE_THRESHOLD)->toBe(6);
});

test('the grid draws for resources alone, the one origin whose rows declare the same abilities', function (): void {
    expect(PermissionMatrixLayout::drawsGrid(EntityOrigin::Resource))->toBeTrue()
        ->and(PermissionMatrixLayout::drawsGrid(EntityOrigin::Page))->toBeFalse()
        ->and(PermissionMatrixLayout::drawsGrid(EntityOrigin::Widget))->toBeFalse()
        ->and(PermissionMatrixLayout::drawsGrid(EntityOrigin::Custom))->toBeFalse();
});

test('a grid card carries an id of its own, so collapse-all can address it', function (): void {
    expect(PermissionMatrixLayout::gridCardId(EntityOrigin::Resource))->toBe('permission-card-grid-resource')
        ->and(PermissionMatrixLayout::gridCardId(EntityOrigin::Custom))->toBe('permission-card-grid-custom');
});

test('the columns are one per ability name, ordered by blast radius like the bands were', function (): void {
    $columns = PermissionMatrixLayout::columns([
        new Ability('forceDelete'),
        new Ability('view'),
        new Ability('update'),
        new Ability('delete'),
    ]);

    expect(array_map(fn (Ability $ability): string => $ability->name, $columns))
        ->toBe(['view', 'update', 'delete', 'forceDelete']);
});

test('an ability two rows both declare takes a single column', function (): void {
    $columns = PermissionMatrixLayout::columns([
        new Ability('view'),
        new Ability('update'),
        new Ability('view'),
    ]);

    expect(array_map(fn (Ability $ability): string => $ability->name, $columns))
        ->toBe(['view', 'update']);
});

test('a grid with no rows has no columns', function (): void {
    expect(PermissionMatrixLayout::columns([]))->toBeEmpty();
});

test('a row is hidden by the same expression a card was, so the search reads one way', function (): void {
    $entity = new Entity('security/users', 'Users');

    expect(PermissionMatrixLayout::searchAttributes($entity))
        ->toBe(['x-show' => PermissionMatrixLayout::searchJs($entity)])
        ->and(PermissionMatrixLayout::searchJs($entity))
        ->toContain('query.length === 0')
        ->toContain('query.toLowerCase()');
});
