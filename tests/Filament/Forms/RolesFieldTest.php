<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Filament\Forms\RolesField;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users\Pages\EditUser;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Models\Security\User;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

pest()->extend(TestCase::class);

beforeEach(function (): void {
    Artisan::call('filament-permission:sync');
});

function fieldEditor(string ...$permissions): User
{
    $editor = User::create(['name' => 'Editor', 'email' => Str::random(10).'@example.test', 'password' => 'irrelevant']);
    $editor->givePermissionTo($permissions);

    actingAs($editor);

    return $editor;
}

function fieldHolder(): User
{
    return User::create(['name' => 'Amaru', 'email' => Str::random(10).'@example.test', 'password' => 'irrelevant']);
}

function fieldRole(string $name, string ...$permissions): Role
{
    /** @var Role $role */
    $role = Role::create(['name' => $name, 'guard_name' => 'web']);
    $role->givePermissionTo($permissions);

    return $role;
}

test('a role beyond the editor is offered locked, and the rest are not', function (): void {
    fieldEditor('security/users.view', 'security/users.update');

    $within = fieldRole('reader', 'security/users.view');
    $beyond = fieldRole('mighty', 'security/users.forceDelete');

    $field = RolesField::make();

    expect($field->isOptionDisabled((string) $beyond->getKey(), 'mighty'))->toBeTrue()
        ->and($field->isOptionDisabled((string) $within->getKey(), 'reader'))->toBeFalse();
});

test('saving the form leaves a locked role exactly where it was', function (): void {
    fieldEditor('security/users.view', 'security/users.update');

    $within = fieldRole('reader', 'security/users.view');
    $beyond = fieldRole('mighty', 'security/users.forceDelete');

    $holder = fieldHolder();
    $holder->assignRole($beyond);

    livewire(EditUser::class, ['record' => $holder->getKey()])
        ->fillForm(['roles' => [(string) $within->getKey(), (string) $beyond->getKey()]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($holder->refresh()->hasRole('mighty'))->toBeTrue()
        ->and($holder->hasRole('reader'))->toBeTrue();
});

test('a role the editor may hand out can also be taken back', function (): void {
    fieldEditor('security/users.view', 'security/users.update');

    $within = fieldRole('reader', 'security/users.view');

    $holder = fieldHolder();
    $holder->assignRole($within);

    livewire(EditUser::class, ['record' => $holder->getKey()])
        ->fillForm(['roles' => []])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($holder->refresh()->hasRole('reader'))->toBeFalse();
});

test('it says what each role carries, so a name is not the only thing to go on', function (): void {
    fieldEditor('security/users.view', 'security/users.update');

    fieldRole('reader', 'security/users.view');
    fieldRole('newborn');

    $descriptions = RolesField::make()->getDescriptions();

    expect(implode(' ', array_map(strval(...), $descriptions)))
        ->toContain('carries one permission')
        ->toContain('carries nothing');
});
