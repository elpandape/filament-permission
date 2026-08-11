<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use ElPandaPe\FilamentPermission\Filament\PanelDiscovery;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\RoleResource;
use ElPandaPe\FilamentPermission\Tests\Fixtures\NavigationGroup;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;

pest()->extend(TestCase::class);

test('the configuration exposes exactly the documented groups', function (): void {
    /** @var array<string, mixed> $config */
    $config = config('filament-permissions');
    expect(array_keys($config))
        ->toBe(['policies', 'discovery', 'custom', 'navigation', 'relation', 'super_admin', 'grants', 'key', 'labels', 'scopes']);
});

test('the relation group names an icon for each of the two reading actions', function (): void {
    /** @var array<string, mixed> $packaged */
    $packaged = require __DIR__.'/../config/filament-permissions.php';

    expect($packaged['relation'])->toBe([
        'view_icon' => Heroicon::OutlinedEye,
        'permissions_icon' => Heroicon::OutlinedKey,
    ]);
});

test('the custom group declares nothing by default', function (): void {
    expect(config('filament-permissions.custom'))->toBe([]);
});

test('the grants group neither lifts anybody nor reserves anything by default, so a fresh install delegates exactly what it did before', function (): void {
    /** @var array<string, mixed> $packaged */
    $packaged = require __DIR__.'/../config/filament-permissions.php';

    expect($packaged['grants'])->toBe([
        'unrestricted' => null,
        'reserved' => [],
    ]);
});

test('the labels group carries a table for abilities, their short form, origins and scopes', function (): void {
    /** @var array<string, mixed> $labels */
    $labels = config('filament-permissions.labels');

    expect(array_keys($labels))->toBe(['abilities', 'abilities_short', 'origins', 'scopes']);
});

test('the labels table carries no override by default, so the package own translations are what a fresh install shows', function (): void {
    /** @var array<string, mixed> $packaged */
    $packaged = require __DIR__.'/../config/filament-permissions.php';

    expect($packaged['labels'])->toBe([
        'abilities' => [],
        'abilities_short' => [],
        'origins' => [],
        'scopes' => [],
    ]);
});

test('the scopes table classifies nothing by default, so the shipped table is what a fresh install uses', function (): void {
    /** @var array<string, mixed> $packaged */
    $packaged = require __DIR__.'/../config/filament-permissions.php';

    expect($packaged['scopes'])->toBe([]);
});

test('the navigation group carries the presentation decisions and the route', function (): void {
    /** @var array<string, mixed> $navigation */
    $navigation = config('filament-permissions.navigation');

    expect(array_keys($navigation))->toBe(['icon', 'group', 'sort', 'slug']);
});

test('the packaged default icon needs no icon package beyond Filament', function (): void {
    /** @var array<string, mixed> $packaged */
    $packaged = require __DIR__.'/../config/filament-permissions.php';

    expect($packaged['navigation'])->toBe([
        'icon' => Heroicon::OutlinedShieldCheck,
        'group' => null,
        'sort' => null,
        'slug' => 'security/roles',
    ]);
});

test('the roles resource lives at security/roles out of the box', function (): void {
    expect(RoleResource::getSlug())->toBe('security/roles');
});

test('moving the slug moves the route and renames the permissions with it', function (): void {
    config()->set('filament-permissions.navigation.slug', 'admin/roles');

    $catalog = new PermissionCatalog;

    new PanelDiscovery(Filament::getPanel('admin'))->discover($catalog);

    expect(RoleResource::getSlug())->toBe('admin/roles')
        ->and($catalog->has('admin/roles.viewAny'))->toBeTrue()
        ->and($catalog->has('security/roles.viewAny'))->toBeFalse();
});

test('an unusable slug leaves the resource on the route it ships with', function (): void {
    config()->set('filament-permissions.navigation.slug', ['security/roles']);

    expect(RoleResource::getSlug())->toBe('security/roles');
});

test('the resource takes its navigation from the configuration', function (): void {
    config()->set('filament-permissions.navigation', [
        'icon' => Heroicon::OutlinedShieldCheck,
        'group' => 'Seguridad',
        'sort' => 7,
    ]);

    expect(RoleResource::getNavigationIcon())->toBe(Heroicon::OutlinedShieldCheck)
        ->and(RoleResource::getNavigationGroup())->toBe('Seguridad')
        ->and(RoleResource::getNavigationSort())->toBe(7);
});

test('the icon and the group also accept a plain string', function (): void {
    config()->set('filament-permissions.navigation.icon', 'lucide-shield-check');
    config()->set('filament-permissions.navigation.group', 'Security');

    expect(RoleResource::getNavigationIcon())->toBe('lucide-shield-check')
        ->and(RoleResource::getNavigationGroup())->toBe('Security');
});

test('the group also accepts an enum that is not backed', function (): void {
    config()->set('filament-permissions.navigation.group', NavigationGroup::Security);

    expect(RoleResource::getNavigationGroup())->toBe(NavigationGroup::Security);
});

test('an unusable navigation value leaves Filament with its own default', function (): void {
    config()->set('filament-permissions.navigation', [
        'icon' => null,
        'group' => null,
        'sort' => null,
    ]);

    expect(RoleResource::getNavigationIcon())->toBeNull()
        ->and(RoleResource::getNavigationGroup())->toBeNull()
        ->and(RoleResource::getNavigationSort())->toBeNull();
});

test('the policy methods match the abilities Filament actually asks for', function (): void {
    expect(config('filament-permissions.policies.methods'))->toBe([
        'viewAny', 'view', 'create', 'update', 'delete', 'deleteAny',
        'restore', 'restoreAny', 'forceDelete', 'forceDeleteAny',
        'reorder', 'replicate',
    ]);
});
