<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Catalog\AbilityScope;
use ElPandaPe\FilamentPermission\Tests\TestCase;

pest()->extend(TestCase::class);

test('the shipped table classifies every ability the package declares by default', function (): void {
    /** @var array<int, string> $methods */
    $methods = config('filament-permissions.policies.methods');

    foreach ($methods as $method) {
        expect(AbilityScope::for($method))->not->toBe(AbilityScope::Other);
    }
});

test('reading is separated from writing, removing is separated from destroying', function (): void {
    expect(AbilityScope::for('viewAny'))->toBe(AbilityScope::Read)
        ->and(AbilityScope::for('view'))->toBe(AbilityScope::Read)
        ->and(AbilityScope::for('create'))->toBe(AbilityScope::Write)
        ->and(AbilityScope::for('update'))->toBe(AbilityScope::Write)
        ->and(AbilityScope::for('delete'))->toBe(AbilityScope::Remove)
        ->and(AbilityScope::for('deleteAny'))->toBe(AbilityScope::Remove)
        ->and(AbilityScope::for('forceDelete'))->toBe(AbilityScope::Destroy)
        ->and(AbilityScope::for('forceDeleteAny'))->toBe(AbilityScope::Destroy);
});

test('restoring is a write and never a removal, because it is what undoes one', function (): void {
    expect(AbilityScope::for('restore'))->toBe(AbilityScope::Write)
        ->and(AbilityScope::for('restoreAny'))->toBe(AbilityScope::Write);
});

test('an ability the package never shipped is unclassified rather than guessed at', function (): void {
    expect(AbilityScope::for('impersonate'))->toBe(AbilityScope::Other);
});

test('the configuration classifies an ability the package could not have known about', function (): void {
    config()->set('filament-permissions.scopes', ['impersonate' => 'destroy']);

    expect(AbilityScope::for('impersonate'))->toBe(AbilityScope::Destroy);
});

test('the configuration outranks the shipped table, for a project whose delete really is final', function (): void {
    config()->set('filament-permissions.scopes', ['delete' => 'destroy']);

    expect(AbilityScope::for('delete'))->toBe(AbilityScope::Destroy);
});

test('a mangled scopes group falls through to the shipped table instead of throwing', function (): void {
    config()->set('filament-permissions.scopes', 'destroy');

    expect(AbilityScope::for('delete'))->toBe(AbilityScope::Remove);
});

test('a scope that is not a string falls through to the shipped table', function (): void {
    config()->set('filament-permissions.scopes', ['delete' => ['destroy']]);

    expect(AbilityScope::for('delete'))->toBe(AbilityScope::Remove);
});

test('a scope naming a case that does not exist falls through to the shipped table', function (): void {
    config()->set('filament-permissions.scopes', ['delete' => 'catastrophic']);

    expect(AbilityScope::for('delete'))->toBe(AbilityScope::Remove);
});

test('a mangled scope on an ability the package never shipped still lands in unclassified', function (): void {
    config()->set('filament-permissions.scopes', ['impersonate' => 'catastrophic']);

    expect(AbilityScope::for('impersonate'))->toBe(AbilityScope::Other);
});

test('the drawing order runs by blast radius and leaves the unclassified last', function (): void {
    expect(AbilityScope::ordered())->toBe([
        AbilityScope::Read,
        AbilityScope::Write,
        AbilityScope::Remove,
        AbilityScope::Destroy,
        AbilityScope::Other,
    ]);
});

test('the drawing order holds every case, so no ability can fall out of the matrix', function (): void {
    expect(AbilityScope::ordered())->toEqualCanonicalizing(AbilityScope::cases());
});
