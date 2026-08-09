<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\FilamentPermissionServiceProvider;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Illuminate\Translation\Translator;

pest()->extend(TestCase::class);

test('the service provider is registered by package discovery', function (): void {
    expect(app()->getLoadedProviders())
        ->toHaveKey(FilamentPermissionServiceProvider::class);
});

test('the package configuration is merged', function (): void {
    expect(config('filament-permissions.policies.methods'))
        ->toBeArray()
        ->toContain('viewAny', 'update', 'delete');
});

test('the package ships the super admin switched off', function (): void {
    /** @var array<string, mixed> $packaged */
    $packaged = require __DIR__.'/../config/filament-permissions.php';

    expect($packaged['super_admin'])->toBe(['enabled' => false, 'role' => null]);
});

test('the service provider registers the package translations with the app translator', function (): void {
    /** @var Translator $translator */
    $translator = app('translator');

    expect($translator->getLoader()->namespaces())->toHaveKey('filament-permissions');
});

test('the registered translations path resolves to the files the package ships', function (): void {
    /** @var Translator $translator */
    $translator = app('translator');

    /** @var array<string, mixed> $lines */
    $lines = $translator->getLoader()->load('en', 'roles', 'filament-permissions');

    expect($lines)
        ->toHaveKey('abilities.viewAny', 'View list')
        ->toHaveKey('origins.resource', 'Resources');
});
