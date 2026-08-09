<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Catalog\EntityOrigin;
use ElPandaPe\FilamentPermission\Catalog\PermissionLabel;
use ElPandaPe\FilamentPermission\Tests\TestCase;

pest()->extend(TestCase::class);

test('it falls back to the package own translation for a default ability', function (): void {
    expect(PermissionLabel::ability('viewAny'))->toBe('View list')
        ->and(PermissionLabel::ability('forceDeleteAny'))->toBe('Permanently delete in bulk');
});

test('it falls back to the package own translation for every origin the catalogue can record', function (): void {
    expect(PermissionLabel::origin(EntityOrigin::Resource))->toBe('Resources')
        ->and(PermissionLabel::origin(EntityOrigin::Page))->toBe('Pages')
        ->and(PermissionLabel::origin(EntityOrigin::Widget))->toBe('Widgets')
        ->and(PermissionLabel::origin(EntityOrigin::Custom))->toBe('Custom');
});

test('a config override wins over the package own translation', function (): void {
    config()->set('filament-permissions.labels.abilities.viewAny', 'See the list');
    config()->set('filament-permissions.labels.origins.resource', 'Modules');

    expect(PermissionLabel::ability('viewAny'))->toBe('See the list')
        ->and(PermissionLabel::origin(EntityOrigin::Resource))->toBe('Modules');
});

test('an ability nobody named still reads as words', function (): void {
    expect(PermissionLabel::ability('exportToSpreadsheet'))->toBe('Export To Spreadsheet');
});

test('every policy method the package declares has a translation of its own', function (): void {
    /** @var array<int, string> $methods */
    $methods = config('filament-permissions.policies.methods');
    /** @var array<string, mixed> $packaged */
    $packaged = require __DIR__.'/../../resources/lang/en/roles.php';
    /** @var array<string, string> $abilities */
    $abilities = $packaged['abilities'];

    expect(array_diff($methods, array_keys($abilities)))->toBeEmpty();
});

test('every origin the catalogue can record has a translation of its own', function (): void {
    /** @var array<string, mixed> $packaged */
    $packaged = require __DIR__.'/../../resources/lang/en/roles.php';
    /** @var array<string, string> $origins */
    $origins = $packaged['origins'];

    expect(array_diff(
        array_map(fn (EntityOrigin $origin): string => $origin->value, EntityOrigin::cases()),
        array_keys($origins),
    ))->toBeEmpty();
});

test('a table somebody replaced with something that is not a table falls back to the package own translation instead of throwing', function (): void {
    config()->set('filament-permissions.labels.abilities', 'none of this is a table');
    config()->set('filament-permissions.labels.origins', 'neither is this');

    expect(PermissionLabel::ability('viewAny'))->toBe('View list')
        ->and(PermissionLabel::origin(EntityOrigin::Widget))->toBe('Widgets');
});

test('a table somebody replaced still falls all the way to headline-casing for an ability neither link names', function (): void {
    config()->set('filament-permissions.labels.abilities', 'none of this is a table');

    expect(PermissionLabel::ability('exportToSpreadsheet'))->toBe('Export To Spreadsheet');
});

test('an entry that is not a string falls back to the package own translation too', function (): void {
    config()->set('filament-permissions.labels.abilities.viewAny', ['See the list']);

    expect(PermissionLabel::ability('viewAny'))->toBe('View list');
});

test('the short label is the word a grid column carries, not the full sentence', function (): void {
    expect(PermissionLabel::abilityShort('viewAny'))->toBe('List')
        ->and(PermissionLabel::abilityShort('forceDeleteAny'))->toBe('Permanent')
        ->and(PermissionLabel::ability('forceDeleteAny'))->toBe('Permanently delete in bulk');
});

test('a config override wins over the packaged short label', function (): void {
    config()->set('filament-permissions.labels.abilities_short.viewAny', 'Index');

    expect(PermissionLabel::abilityShort('viewAny'))->toBe('Index');
});

test('the three abilities that act on every record at once are the ones marked as a batch', function (): void {
    expect(PermissionLabel::abilityIsBulk('deleteAny'))->toBeTrue()
        ->and(PermissionLabel::abilityIsBulk('restoreAny'))->toBeTrue()
        ->and(PermissionLabel::abilityIsBulk('forceDeleteAny'))->toBeTrue();
});

test('viewAny is not one of them, because listing is not acting on everything', function (): void {
    expect(PermissionLabel::abilityIsBulk('viewAny'))->toBeFalse()
        ->and(PermissionLabel::abilityIsBulk('view'))->toBeFalse()
        ->and(PermissionLabel::abilityIsBulk('delete'))->toBeFalse();
});

test('the mark is not read off the Any suffix, so an ability nobody shipped stays unmarked', function (): void {
    expect(PermissionLabel::abilityIsBulk('exportAny'))->toBeFalse();
});

test('an ability nobody shortened falls back to its full label, never to a blank', function (): void {
    config()->set('filament-permissions.labels.abilities.impersonate', 'Impersonate');

    expect(PermissionLabel::abilityShort('impersonate'))->toBe('Impersonate')
        ->and(PermissionLabel::abilityShort('exportReport'))->toBe('Export Report');
});
