<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Pages\CreateRole;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Schemas\RoleForm;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Models\Security\User;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Lang;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

pest()->extend(TestCase::class);

beforeEach(function (): void {
    Artisan::call('filament-permission:sync');
});

test('it creates a role with the permissions the creator holds', function (): void {
    $creator = User::factory()->create();
    $creator->givePermissionTo('security/users.view');
    actingAs($creator);

    livewire(CreateRole::class)
        ->fillForm(['name' => 'editor', 'permissions' => ['security/users' => ['security/users.view']]])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Role::query()->where('name', 'editor')->first()?->permissions->pluck('name')->all())
        ->toBe(['security/users.view']);
});

test('nobody can seed a role with a permission they do not hold', function (): void {
    $creator = User::factory()->create();
    $creator->givePermissionTo('security/users.view');
    actingAs($creator);

    livewire(CreateRole::class)
        ->fillForm(['name' => 'editor', 'permissions' => ['security/users' => ['security/users.view', 'security/users.forceDeleteAny']]])
        ->call('create')
        ->assertHasFormErrors();

    expect(Role::query()->where('name', 'editor')->exists())->toBeFalse();
});

test('the configured lift lets a role manager build a profile out of permissions they do not hold', function (): void {
    config()->set('filament-permissions.grants.unrestricted', 'security/roles.update');

    $creator = User::factory()->create();
    $creator->givePermissionTo('security/roles.update');
    actingAs($creator);

    expect(RoleForm::grantable())->toHaveKey('security/users.forceDeleteAny');

    livewire(CreateRole::class)
        ->fillForm(['name' => 'editor', 'permissions' => ['security/users' => ['security/users.forceDeleteAny']]])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Role::query()->where('name', 'editor')->first()?->permissions->pluck('name')->all())
        ->toBe(['security/users.forceDeleteAny']);
});

test('a reserved permission stays out of reach of the lift', function (): void {
    config()->set('filament-permissions.grants.unrestricted', 'security/roles.update');
    config()->set('filament-permissions.grants.reserved', ['security/users.forceDelete*']);

    $creator = User::factory()->create();
    $creator->givePermissionTo('security/roles.update');
    actingAs($creator);

    expect(RoleForm::grantable())->not->toHaveKey('security/users.forceDeleteAny');

    livewire(CreateRole::class)
        ->fillForm(['name' => 'editor', 'permissions' => ['security/users' => ['security/users.forceDeleteAny']]])
        ->call('create')
        ->assertHasFormErrors();

    expect(Role::query()->where('name', 'editor')->exists())->toBeFalse();
});

test('it creates a role under the guard the catalogue was synced with', function (): void {
    actingAs(User::factory()->create());

    livewire(CreateRole::class)
        ->fillForm(['name' => 'editor'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Role::query()->where('name', 'editor')->first()?->guard_name)->toBe('web');
});

test('nobody can create a role taking the privileged name', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');

    actingAs(User::factory()->create());

    livewire(CreateRole::class)
        ->fillForm(['name' => 'super-admin'])
        ->call('create')
        ->assertHasFormErrors(['name']);

    expect(Role::query()->where('name', 'super-admin')->exists())->toBeFalse();
});

test('nobody can create a role taking the privileged name in another case', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');

    actingAs(User::factory()->create());

    livewire(CreateRole::class)
        ->fillForm(['name' => 'Super-Admin'])
        ->call('create')
        ->assertHasFormErrors(['name']);

    expect(Role::query()->where('name', 'Super-Admin')->exists())->toBeFalse();
});

test('with no privileged role configured that name is just a name', function (): void {
    config()->set('filament-permissions.super_admin.enabled', false);
    config()->set('filament-permissions.super_admin.role');

    actingAs(User::factory()->create());

    livewire(CreateRole::class)
        ->fillForm(['name' => 'super-admin'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Role::query()->where('name', 'super-admin')->exists())->toBeTrue();
});

test('a duplicate role name is rejected by the form', function (): void {
    actingAs(User::factory()->create());
    Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(CreateRole::class)
        ->fillForm(['name' => 'editor'])
        ->call('create')
        ->assertHasFormErrors(['name']);
});

test('the create heading names the resource in the words the package ships', function (): void {
    actingAs(User::factory()->create());

    livewire(CreateRole::class)->assertSee('Create Role');
});

test('the singular label comes from the translator and not from the vendor model class name', function (): void {
    Lang::addLines(['roles.resource.model_label' => 'profile'], 'en', 'filament-permissions');

    actingAs(User::factory()->create());

    livewire(CreateRole::class)
        ->assertSee('Create Profile')
        ->assertDontSee('Create Role');
});
