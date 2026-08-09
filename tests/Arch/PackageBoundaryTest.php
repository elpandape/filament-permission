<?php

declare(strict_types=1);

use Composer\Autoload\ClassLoader;
use ElPandaPe\FilamentPermission\FilamentPermissionServiceProvider;

$filamentNamespaces = [];

foreach (ClassLoader::getRegisteredLoaders() as $loader) {
    foreach (array_keys($loader->getPrefixesPsr4()) as $prefix) {
        if (str_starts_with($prefix, 'Filament\\')) {
            $filamentNamespaces[mb_rtrim($prefix, '\\')] = true;
        }
    }
}

$filamentNamespaces = array_keys($filamentNamespaces);

/*
 * Pins the list the boundary rule below is handed: `not->toUse([])` passes without checking
 * anything, so a Filament package going missing would leave the boundary green and blind.
 */
test('the boundary check covers every installed Filament namespace', function () use ($filamentNamespaces): void {
    expect($filamentNamespaces)->toEqualCanonicalizing([
        'Filament',
        'Filament\Actions',
        'Filament\Forms',
        'Filament\Infolists',
        'Filament\Notifications',
        'Filament\QueryBuilder',
        'Filament\Schemas',
        'Filament\Support',
        'Filament\Tables',
        'Filament\Widgets',
    ]);
});

arch('the permission package core does not know about Filament')
    ->expect([
        'ElPandaPe\FilamentPermission\Catalog',
        'ElPandaPe\FilamentPermission\Contracts',
        'ElPandaPe\FilamentPermission\Authorization',
        'ElPandaPe\FilamentPermission\Commands',
    ])
    ->each->not->toUse($filamentNamespaces);

arch('only the adapter knows about Filament')
    ->expect('ElPandaPe\FilamentPermission\Filament')
    ->toOnlyBeUsedIn([
        'ElPandaPe\FilamentPermission\Filament',
        'ElPandaPe\FilamentPermission\Tests\Fixtures\Providers\Filament',
        FilamentPermissionServiceProvider::class,
    ]);
