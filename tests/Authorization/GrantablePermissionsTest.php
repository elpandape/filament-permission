<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Authorization\GrantablePermissions;
use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Models\Security\User;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Spatie\Permission\Models\Permission;

use function Pest\Laravel\actingAs;

pest()->extend(TestCase::class);

/** Two prefixes and a repeated ability, so a wildcard has something to match and something to miss. */
function delegationCatalogue(): PermissionCatalog
{
    $catalog = new PermissionCatalog;
    $catalog->add(new Entity('security/users', 'Users'), new Ability('view'), new Ability('update'));
    $catalog->add(new Entity('billing/invoices', 'Invoices'), new Ability('view'), new Ability('forceDelete'));
    $catalog->add(new Entity('billing/plans', 'Plans'), new Ability('view'), new Ability('forceDelete'));

    return $catalog;
}

/**
 * The lift permission is deliberately outside the catalogue: what it unlocks is the screen, not
 * a checkbox on it.
 *
 * @param  array<int, string>  $held
 */
function editorHolding(array $held): void
{
    foreach ([...delegationCatalogue()->names(), 'security/roles.delegate'] as $name) {
        Permission::create(['name' => $name, 'guard_name' => 'web']);
    }

    $editor = User::factory()->create();
    $editor->givePermissionTo($held);

    actingAs($editor);
}

test('with nothing configured it offers what the editor holds and nothing else', function (): void {
    editorHolding(['security/users.view']);

    expect(GrantablePermissions::from(delegationCatalogue()))
        ->toBe(['security/users.view' => 'security/users.view']);
});

test('a request without a user is offered nothing', function (): void {
    expect(GrantablePermissions::from(delegationCatalogue()))->toBeEmpty();
});

test('holding the configured lift offers the whole catalogue, not only what the editor holds', function (): void {
    config()->set('filament-permissions.grants.unrestricted', 'security/roles.delegate');

    editorHolding(['security/roles.delegate']);

    expect(array_keys(GrantablePermissions::from(delegationCatalogue())))->toBe([
        'security/users.view',
        'security/users.update',
        'billing/invoices.view',
        'billing/invoices.forceDelete',
        'billing/plans.view',
        'billing/plans.forceDelete',
    ]);
});

test('the lift does nothing for somebody who does not hold it', function (): void {
    config()->set('filament-permissions.grants.unrestricted', 'security/roles.delegate');

    editorHolding(['security/users.view']);

    expect(array_keys(GrantablePermissions::from(delegationCatalogue())))->toBe(['security/users.view']);
});

test('a lift that is not a permission name lifts nobody', function (): void {
    config()->set('filament-permissions.grants.unrestricted', 42);

    editorHolding(['security/users.view']);

    expect(array_keys(GrantablePermissions::from(delegationCatalogue())))->toBe(['security/users.view']);
});

test('a reserved permission is withheld from a holder of the lift', function (): void {
    config()->set('filament-permissions.grants.unrestricted', 'security/roles.delegate');
    config()->set('filament-permissions.grants.reserved', ['billing/invoices.forceDelete']);

    editorHolding(['security/roles.delegate']);

    expect(array_keys(GrantablePermissions::from(delegationCatalogue())))->toBe([
        'security/users.view',
        'security/users.update',
        'billing/invoices.view',
        'billing/plans.view',
        'billing/plans.forceDelete',
    ]);
});

test('a reserved permission is offered to whoever holds it', function (): void {
    config()->set('filament-permissions.grants.unrestricted', 'security/roles.delegate');
    config()->set('filament-permissions.grants.reserved', ['billing/invoices.forceDelete']);

    editorHolding(['security/roles.delegate', 'billing/invoices.forceDelete']);

    expect(array_keys(GrantablePermissions::from(delegationCatalogue())))
        ->toBe(delegationCatalogue()->names());
});

test('holding a reserved permission without any lift still offers it, because holding it is the whole rule', function (): void {
    config()->set('filament-permissions.grants.reserved', ['billing/invoices.forceDelete']);

    editorHolding(['billing/invoices.forceDelete']);

    expect(array_keys(GrantablePermissions::from(delegationCatalogue())))
        ->toBe(['billing/invoices.forceDelete']);
});

test('an editor who holds the whole catalogue is offered all of it, reserved or not', function (): void {
    config()->set('filament-permissions.grants.reserved', ['billing/*.forceDelete', 'security/users.*']);

    editorHolding(delegationCatalogue()->names());

    expect(array_keys(GrantablePermissions::from(delegationCatalogue())))
        ->toBe(delegationCatalogue()->names());
});

test('a wildcard over the entity reserves that ability across every entity it matches', function (): void {
    config()->set('filament-permissions.grants.unrestricted', 'security/roles.delegate');
    config()->set('filament-permissions.grants.reserved', ['billing/*.forceDelete']);

    editorHolding(['security/roles.delegate']);

    expect(array_keys(GrantablePermissions::from(delegationCatalogue())))->toBe([
        'security/users.view',
        'security/users.update',
        'billing/invoices.view',
        'billing/plans.view',
    ]);
});

test('a wildcard over the ability reserves every ability of that entity', function (): void {
    config()->set('filament-permissions.grants.unrestricted', 'security/roles.delegate');
    config()->set('filament-permissions.grants.reserved', ['security/users.*']);

    editorHolding(['security/roles.delegate']);

    expect(array_keys(GrantablePermissions::from(delegationCatalogue())))->toBe([
        'billing/invoices.view',
        'billing/invoices.forceDelete',
        'billing/plans.view',
        'billing/plans.forceDelete',
    ]);
});

test('an entry in the reserved list that is not a name reserves nothing on its own', function (): void {
    config()->set('filament-permissions.grants.unrestricted', 'security/roles.delegate');
    config()->set('filament-permissions.grants.reserved', [42, 'security/users.*']);

    editorHolding(['security/roles.delegate']);

    expect(array_keys(GrantablePermissions::from(delegationCatalogue())))->toBe([
        'billing/invoices.view',
        'billing/invoices.forceDelete',
        'billing/plans.view',
        'billing/plans.forceDelete',
    ]);
});

test('a reserved group that is not a list reserves nothing at all', function (): void {
    config()->set('filament-permissions.grants.unrestricted', 'security/roles.delegate');
    config()->set('filament-permissions.grants.reserved', 'security/users.*');

    editorHolding(['security/roles.delegate']);

    expect(array_keys(GrantablePermissions::from(delegationCatalogue())))
        ->toBe(delegationCatalogue()->names());
});
