<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Authorization\CurrentUser;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Models\Security\User;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

pest()->extend(TestCase::class);

test('a request without a user holds no permission', function (): void {
    Artisan::call('filament-permission:sync');

    expect(CurrentUser::holdsPermission('security/users.view'))->toBeFalse();
});

test('a request without a user holds no role', function (): void {
    Role::create(['name' => 'editor', 'guard_name' => 'web']);

    expect(CurrentUser::holdsRole('editor'))->toBeFalse();
});

test('it sees the permissions the authenticated user was given', function (): void {
    Artisan::call('filament-permission:sync');

    $user = User::factory()->create();
    $user->givePermissionTo('security/users.view');
    actingAs($user);

    expect(CurrentUser::holdsPermission('security/users.view'))->toBeTrue()
        ->and(CurrentUser::holdsPermission('security/users.forceDeleteAny'))->toBeFalse();
});

test('a permission that was never created is simply not held', function (): void {
    actingAs(User::factory()->create());

    expect(CurrentUser::holdsPermission('nothing.at.all'))->toBeFalse();
});

test('it sees the roles the authenticated user was assigned', function (): void {
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    Role::create(['name' => 'reviewer', 'guard_name' => 'web']);

    $user = User::factory()->create();
    $user->assignRole($role);
    actingAs($user);

    expect(CurrentUser::holdsRole('editor'))->toBeTrue()
        ->and(CurrentUser::holdsRole('reviewer'))->toBeFalse();
});
