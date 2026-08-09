<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\CustomPermissions;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Catalog\EntityOrigin;
use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use ElPandaPe\FilamentPermission\Tests\TestCase;

pest()->extend(TestCase::class);

test('no custom permission declared means nothing to discover', function (): void {
    $catalog = new PermissionCatalog;

    CustomPermissions::discover($catalog);

    expect($catalog->names())->toBeEmpty();
});

test('an entity nothing else declared opens a card of its own, tabbed apart', function (): void {
    config()->set('filament-permissions.custom', ['reports' => ['export', 'schedule']]);

    $catalog = new PermissionCatalog;

    CustomPermissions::discover($catalog);

    expect($catalog->has('reports.export'))->toBeTrue()
        ->and($catalog->has('reports.schedule'))->toBeTrue()
        ->and($catalog->entities()['reports']->origin)->toBe(EntityOrigin::Custom)
        ->and($catalog->entities()['reports']->label)->toBe('Reports');
});

test('a key with a slash reads as headline-cased segments joined back together', function (): void {
    config()->set('filament-permissions.custom', ['shop/orders' => ['approve']]);

    $catalog = new PermissionCatalog;

    CustomPermissions::discover($catalog);

    expect($catalog->entities()['shop/orders']->label)->toBe('Shop / Orders');
});

test('an empty segment is dropped from the label instead of leaving a bare slash', function (): void {
    config()->set('filament-permissions.custom', ['shop//orders' => ['approve']]);

    $catalog = new PermissionCatalog;

    CustomPermissions::discover($catalog);

    expect($catalog->entities()['shop//orders']->label)->toBe('Shop / Orders');
});

test('an entity a resource already declared merges the custom ability into its card', function (): void {
    config()->set('filament-permissions.custom', ['security/users' => ['impersonate']]);

    $catalog = new PermissionCatalog;
    $catalog->add(new Entity('security/users', 'Usuarios'), new Ability('viewAny'), new Ability('update'));

    CustomPermissions::discover($catalog);

    expect($catalog->has('security/users.impersonate'))->toBeTrue()
        ->and($catalog->entities()['security/users']->origin)->toBe(EntityOrigin::Resource)
        ->and($catalog->entities()['security/users']->label)->toBe('Usuarios');
});

test('a merged ability lands after the ones the entity already had, not among them', function (): void {
    config()->set('filament-permissions.custom', ['security/users' => ['impersonate']]);

    $catalog = new PermissionCatalog;
    $catalog->add(new Entity('security/users', 'Usuarios'), new Ability('viewAny'), new Ability('update'));

    CustomPermissions::discover($catalog);

    expect(array_map(fn (Ability $ability): string => $ability->name, $catalog->abilitiesFor('security/users')))
        ->toBe(['viewAny', 'update', 'impersonate']);
});

test('a dotted custom entity key is loud outside production', function (): void {
    config()->set('filament-permissions.custom', ['shop.orders' => ['approve']]);

    $catalog = new PermissionCatalog;

    CustomPermissions::discover($catalog);
})->throws(InvalidArgumentException::class, 'The entity key [shop.orders] cannot contain a dot.');

test('a dotted custom entity key closes its own door in production instead of taking the catalogue down', function (): void {
    $this->app->detectEnvironment(fn (): string => 'production');
    config()->set('filament-permissions.custom', [
        'shop.orders' => ['approve'],
        'reports' => ['export'],
    ]);

    $catalog = new PermissionCatalog;

    CustomPermissions::discover($catalog);

    expect($catalog->has('reports.export'))->toBeTrue()
        ->and($catalog->entities())->not->toHaveKey('shop.orders');
});

test('a list where an entity should be a map is loud outside production', function (): void {
    config()->set('filament-permissions.custom', ['reports']);

    $catalog = new PermissionCatalog;

    CustomPermissions::discover($catalog);
})->throws(InvalidArgumentException::class, 'The custom permission key [0] must be a string.');

test('a list where an entity should be a map closes its own door in production', function (): void {
    $this->app->detectEnvironment(fn (): string => 'production');
    config()->set('filament-permissions.custom', ['reports', 'security/users' => ['impersonate']]);

    $catalog = new PermissionCatalog;

    CustomPermissions::discover($catalog);

    expect($catalog->has('security/users.impersonate'))->toBeTrue()
        ->and($catalog->names())->toHaveCount(1);
});

test('a string where the abilities should be a list is loud outside production', function (): void {
    config()->set('filament-permissions.custom', ['reports' => 'export']);

    $catalog = new PermissionCatalog;

    CustomPermissions::discover($catalog);
})->throws(InvalidArgumentException::class, 'The custom abilities declared for [reports] must be a list of strings.');

test('a string where the abilities should be a list closes its own door in production', function (): void {
    $this->app->detectEnvironment(fn (): string => 'production');
    config()->set('filament-permissions.custom', [
        'reports' => 'export',
        'security/users' => ['impersonate'],
    ]);

    $catalog = new PermissionCatalog;

    CustomPermissions::discover($catalog);

    expect($catalog->has('security/users.impersonate'))->toBeTrue()
        ->and($catalog->entities())->not->toHaveKey('reports');
});

test('a non string ability in the list is loud outside production', function (): void {
    config()->set('filament-permissions.custom', ['reports' => ['export', 42]]);

    $catalog = new PermissionCatalog;

    CustomPermissions::discover($catalog);
})->throws(InvalidArgumentException::class, 'The custom abilities declared for [reports] must be a list of strings.');

test('a non string ability in the list closes its own door in production', function (): void {
    $this->app->detectEnvironment(fn (): string => 'production');
    config()->set('filament-permissions.custom', [
        'reports' => ['export', 42],
        'security/users' => ['impersonate'],
    ]);

    $catalog = new PermissionCatalog;

    CustomPermissions::discover($catalog);

    expect($catalog->has('security/users.impersonate'))->toBeTrue()
        ->and($catalog->entities())->not->toHaveKey('reports');
});
