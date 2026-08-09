<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Authorization\ResourcePolicy;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Models\Security\User;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Models\Permission;

pest()->extend(TestCase::class);

function usersPolicy(): ResourcePolicy
{
    return new class extends ResourcePolicy
    {
        protected function entity(): Entity
        {
            return new Entity('users', 'Users');
        }
    };
}

test('it grants when the user holds the matching permission', function (): void {
    Permission::create(['name' => 'users.update', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('users.update');

    expect(usersPolicy()->update($user, $user))->toBeTrue();
});

test('it denies when the permission exists but the user lacks it', function (): void {
    Permission::create(['name' => 'users.update', 'guard_name' => 'web']);
    $user = User::factory()->create();

    expect(usersPolicy()->update($user, $user))->toBeFalse();
});

test('it asks for the ability name Filament uses, not the method name of the resource', function (): void {
    Permission::create(['name' => 'users.viewAny', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('users.viewAny');

    expect(usersPolicy()->viewAny($user))->toBeTrue();
});

test('it grants view when the user holds the matching permission', function (): void {
    Permission::create(['name' => 'users.view', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('users.view');

    expect(usersPolicy()->view($user, $user))->toBeTrue();
});

test('it grants create when the user holds the matching permission', function (): void {
    Permission::create(['name' => 'users.create', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('users.create');

    expect(usersPolicy()->create($user))->toBeTrue();
});

test('it grants delete when the user holds the matching permission', function (): void {
    Permission::create(['name' => 'users.delete', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('users.delete');

    expect(usersPolicy()->delete($user, $user))->toBeTrue();
});

test('it grants deleteAny when the user holds the matching permission', function (): void {
    Permission::create(['name' => 'users.deleteAny', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('users.deleteAny');

    expect(usersPolicy()->deleteAny($user))->toBeTrue();
});

test('it grants restore when the user holds the matching permission', function (): void {
    Permission::create(['name' => 'users.restore', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('users.restore');

    expect(usersPolicy()->restore($user, $user))->toBeTrue();
});

test('it grants restoreAny when the user holds the matching permission', function (): void {
    Permission::create(['name' => 'users.restoreAny', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('users.restoreAny');

    expect(usersPolicy()->restoreAny($user))->toBeTrue();
});

test('it grants forceDelete when the user holds the matching permission', function (): void {
    Permission::create(['name' => 'users.forceDelete', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('users.forceDelete');

    expect(usersPolicy()->forceDelete($user, $user))->toBeTrue();
});

test('it grants forceDeleteAny when the user holds the matching permission', function (): void {
    Permission::create(['name' => 'users.forceDeleteAny', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('users.forceDeleteAny');

    expect(usersPolicy()->forceDeleteAny($user))->toBeTrue();
});

test('it grants reorder when the user holds the matching permission', function (): void {
    Permission::create(['name' => 'users.reorder', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('users.reorder');

    expect(usersPolicy()->reorder($user))->toBeTrue();
});

test('it grants replicate when the user holds the matching permission', function (): void {
    Permission::create(['name' => 'users.replicate', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('users.replicate');

    expect(usersPolicy()->replicate($user, $user))->toBeTrue();
});

test('an unseeded permission throws outside production so a typo is loud', function (): void {
    $user = User::factory()->create();

    usersPolicy()->update($user, $user);
})->throws(PermissionDoesNotExist::class);

test('an unseeded permission denies in production instead of returning a 500', function (): void {
    $this->app->detectEnvironment(fn (): string => 'production');
    $user = User::factory()->create();

    expect(usersPolicy()->update($user, $user))->toBeFalse();
});
