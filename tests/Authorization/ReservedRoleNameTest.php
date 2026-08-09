<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Authorization\ReservedRoleName;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Illuminate\Support\Facades\Validator;

pest()->extend(TestCase::class);

beforeEach(function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');
});

test('it refuses the reserved name', function (): void {
    $validator = Validator::make(['name' => 'super-admin'], ['name' => new ReservedRoleName]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('name'))
        ->toBe('That name is reserved for the role of maximum privilege.');
});

test('it refuses the reserved name written in another case', function (): void {
    expect(Validator::make(['name' => 'Super-Admin'], ['name' => new ReservedRoleName])->fails())->toBeTrue()
        ->and(Validator::make(['name' => 'SUPER-ADMIN'], ['name' => new ReservedRoleName])->fails())->toBeTrue();
});

test('it lets any other name through', function (): void {
    expect(Validator::make(['name' => 'editor'], ['name' => new ReservedRoleName])->fails())->toBeFalse()
        ->and(Validator::make(['name' => 'super-admin-assistant'], ['name' => new ReservedRoleName])->fails())->toBeFalse();
});

test('it reserves nothing while no privileged role is configured', function (): void {
    config()->set('filament-permissions.super_admin.enabled', false);

    expect(Validator::make(['name' => 'super-admin'], ['name' => new ReservedRoleName])->fails())->toBeFalse();
});

test('it lets a value that is not a string through, for other rules to reject', function (): void {
    expect(Validator::make(['name' => ['super-admin']], ['name' => new ReservedRoleName])->fails())->toBeFalse();
});
