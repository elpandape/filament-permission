<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Authorization\PrivilegedRole;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Models\Security\User;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

pest()->extend(TestCase::class);

test('installing the package creates no role at all', function (): void {
    Artisan::call('filament-permission:sync');

    expect(Role::query()->count())->toBe(0);
});

test('it does nothing while disabled', function (): void {
    config()->set('filament-permissions.super_admin.enabled', false);
    Role::create(['name' => 'super-admin', 'guard_name' => 'web']);

    Artisan::call('filament-permission:sync');

    expect(Role::query()->where('name', 'super-admin')->first()?->permissions)->toBeEmpty();
});

test('once enabled it holds every permission that exists', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');
    Role::create(['name' => 'super-admin', 'guard_name' => 'web']);

    Artisan::call('filament-permission:sync');

    expect(Role::query()->where('name', 'super-admin')->first()?->permissions)
        ->toHaveCount(Permission::query()->count());
});

test('the role name is whatever the consumer configured', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'system-owner');
    Role::create(['name' => 'system-owner', 'guard_name' => 'web']);

    Artisan::call('filament-permission:sync');

    expect(Role::query()->where('name', 'system-owner')->first()?->permissions)
        ->not->toBeEmpty();
});

test('a permission added later reaches the role on the next sync', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');
    Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
    Artisan::call('filament-permission:sync');

    Permission::create(['name' => 'reports.view', 'guard_name' => 'web']);
    Artisan::call('filament-permission:sync');

    expect(Role::query()->where('name', 'super-admin')->first()?->permissions)
        ->toHaveCount(Permission::query()->count());
});

test('a permission written straight through the query builder reaches the role despite a warm cache', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');

    $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
    Permission::create(['name' => 'reports.view', 'guard_name' => 'web']);

    app(PermissionRegistrar::class)->getPermissions();

    DB::table('permissions')->insert([
        'name' => 'reports.export',
        'guard_name' => 'web',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    PrivilegedRole::sync(app(PermissionRegistrar::class));

    expect($role->fresh()?->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['reports.export', 'reports.view']);
});

test('it does nothing when the configured role does not exist', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'nonexistent');

    expect(Artisan::call('filament-permission:sync'))->toBe(0)
        ->and(Role::query()->count())->toBe(0);
});

test('it answers no when spatie is configured with something other than table and column names', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'owner');
    config()->set('permission.table_names.model_has_roles');

    expect(PrivilegedRole::isLastHolder(new User, 'owner'))->toBeFalse();
});
