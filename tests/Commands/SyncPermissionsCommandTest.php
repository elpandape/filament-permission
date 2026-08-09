<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

pest()->extend(TestCase::class);

test('it creates every permission the panel declares', function (): void {
    expect(Artisan::call('filament-permission:sync'))->toBe(0)
        ->and(Permission::query()->where('name', 'security/users.update')->exists())->toBeTrue();
});

test('running it twice creates nothing new', function (): void {
    Artisan::call('filament-permission:sync');
    $first = Permission::query()->count();

    expect(Artisan::call('filament-permission:sync'))->toBe(0)
        ->and(Permission::query()->count())->toBe($first);
});

test('it reports orphans without deleting them', function (): void {
    Artisan::call('filament-permission:sync');
    Permission::create(['name' => 'ghosts.view', 'guard_name' => 'web']);

    expect(Artisan::call('filament-permission:sync'))->toBe(0)
        ->and(Artisan::output())->toContain('ghosts.view')
        ->and(Permission::query()->where('name', 'ghosts.view')->exists())->toBeTrue();
});

test('prune deletes the orphans and their role assignments', function (): void {
    Artisan::call('filament-permission:sync');
    $orphan = Permission::create(['name' => 'ghosts.view', 'guard_name' => 'web']);
    $role = Role::create(['name' => 'ghost hunter', 'guard_name' => 'web']);
    $role->givePermissionTo($orphan);

    expect(Artisan::call('filament-permission:sync', ['--prune' => true]))->toBe(0)
        ->and(Permission::query()->where('name', 'ghosts.view')->exists())->toBeFalse()
        ->and($role->fresh()?->permissions)->toBeEmpty();
});

test('check exits non zero when the database has drifted', function (): void {
    expect(Artisan::call('filament-permission:sync', ['--check' => true]))->toBe(1);
});

test('check exits zero once everything is in sync', function (): void {
    Artisan::call('filament-permission:sync');

    expect(Artisan::call('filament-permission:sync', ['--check' => true]))->toBe(0);
});

test('check reports orphans without writing anything', function (): void {
    Artisan::call('filament-permission:sync');
    Permission::create(['name' => 'ghosts.view', 'guard_name' => 'web']);

    expect(Artisan::call('filament-permission:sync', ['--check' => true]))->toBe(1)
        ->and(Artisan::output())->toContain('ghosts.view')
        ->and(Permission::query()->where('name', 'ghosts.view')->exists())->toBeTrue();
});

test('--panel= with the id of a registered panel syncs the same as omitting it', function (): void {
    expect(Artisan::call('filament-permission:sync', ['--panel' => 'admin']))->toBe(0)
        ->and(Permission::query()->where('name', 'security/users.update')->exists())->toBeTrue();
});

test('--panel= with an id that is not registered fails and writes nothing', function (): void {
    expect(Artisan::call('filament-permission:sync', ['--panel' => 'ghost-panel']))->toBe(1)
        ->and(Artisan::output())->toContain('ghost-panel')
        ->and(Permission::query()->count())->toBe(0);
});

test('omitting --panel still resolves the default panel', function (): void {
    expect(Artisan::call('filament-permission:sync'))->toBe(0)
        ->and(Permission::query()->where('name', 'security/users.update')->exists())->toBeTrue();
});

test('it flushes the permission cache so the new rows are visible immediately', function (): void {
    Artisan::call('filament-permission:sync');

    expect(app(PermissionRegistrar::class)->getPermissions(['name' => 'security/users.update']))
        ->not->toBeEmpty();
});

test('it writes every permission in a handful of queries, not one per row', function (): void {
    DB::enableQueryLog();
    Artisan::call('filament-permission:sync');
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queries)->toBeLessThan(15);
});

test('it creates a custom permission on an entity nothing else declares', function (): void {
    config()->set('filament-permissions.custom', ['reports' => ['export']]);

    expect(Artisan::call('filament-permission:sync'))->toBe(0)
        ->and(Permission::query()->where('name', 'reports.export')->exists())->toBeTrue();
});

test('it creates a custom permission that merges into an entity a resource already declares', function (): void {
    config()->set('filament-permissions.custom', ['security/users' => ['impersonate']]);

    expect(Artisan::call('filament-permission:sync'))->toBe(0)
        ->and(Permission::query()->where('name', 'security/users.impersonate')->exists())->toBeTrue();
});

test('prune does not delete a custom permission while it is still declared', function (): void {
    config()->set('filament-permissions.custom', ['reports' => ['export']]);
    Artisan::call('filament-permission:sync');

    expect(Artisan::call('filament-permission:sync', ['--prune' => true]))->toBe(0)
        ->and(Permission::query()->where('name', 'reports.export')->exists())->toBeTrue();
});

test('prune deletes a custom permission once it is no longer declared', function (): void {
    config()->set('filament-permissions.custom', ['reports' => ['export']]);
    Artisan::call('filament-permission:sync');

    config()->set('filament-permissions.custom', []);

    expect(Artisan::call('filament-permission:sync', ['--prune' => true]))->toBe(0)
        ->and(Permission::query()->where('name', 'reports.export')->exists())->toBeFalse();
});
