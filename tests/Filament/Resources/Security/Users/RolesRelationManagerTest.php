<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Filament\RelationManagers\RolesRelationManager;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users\Pages\EditUser;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Models\Security\User;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Policies\RolePolicy;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Policies\UserPolicy;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

pest()->extend(TestCase::class);

beforeEach(function (): void {
    Artisan::call('filament-permission:sync');

    // Registered here and not in the TestCase: a panel governed by this package has a
    // policy for everything it administers, and this is the only file that needs the test
    // application to behave like one. Put them everywhere and every other role test starts
    // being told no, which is a different subject.
    Gate::policy(User::class, UserPolicy::class);
    Gate::policy(Role::class, RolePolicy::class);
});

function holder(): User
{
    return User::create(['name' => 'Amaru', 'email' => Str::random(10).'@example.test', 'password' => 'irrelevant']);
}

function editorWho(string ...$permissions): User
{
    $editor = User::create(['name' => 'Editor', 'email' => Str::random(10).'@example.test', 'password' => 'irrelevant']);
    $editor->givePermissionTo($permissions);

    actingAs($editor);

    return $editor;
}

function roleWith(string $name, string ...$permissions): Role
{
    /** @var Role $role */
    $role = Role::create(['name' => $name, 'guard_name' => 'web']);
    $role->givePermissionTo($permissions);

    return $role;
}

/** @return Testable<Component> */
function manager(User $owner): Testable
{
    return livewire(RolesRelationManager::class, [
        'ownerRecord' => $owner,
        'pageClass' => EditUser::class,
    ]);
}

test('it lists the roles the record holds, and what each one carries', function (): void {
    editorWho('security/roles.viewAny', 'security/users.update');

    $owner = holder();
    $owner->assignRole(roleWith('editor', 'security/users.view', 'security/users.update'));

    manager($owner)
        ->assertCanSeeTableRecords(Role::query()->where('name', 'editor')->get())
        ->assertSee('editor')
        ->assertSee('2');
});

test('it is not shown to somebody the panel does not let near roles', function (): void {
    editorWho('security/users.update');

    expect(RolesRelationManager::canViewForRecord(holder(), EditUser::class))->toBeFalse();

    editorWho('security/roles.viewAny', 'security/users.update');

    expect(RolesRelationManager::canViewForRecord(holder(), EditUser::class))->toBeTrue();
});

test('a role carrying more than the editor could grant is refused, not merely hidden', function (): void {
    editorWho('security/roles.viewAny', 'security/users.update', 'security/users.view');

    $owner = holder();
    $beyond = roleWith('destroyer', 'security/users.forceDelete');

    manager($owner)->callAction(TestAction::make('attach')->table(), ['recordId' => $beyond->getKey()]);

    expect($owner->refresh()->hasRole('destroyer'))->toBeFalse();
});

test('the privileged role is handed to nobody, whatever the editor holds', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');

    $editor = editorWho('security/roles.viewAny', 'security/users.update');
    $editor->givePermissionTo(Permission::query()->pluck('name')->all());

    $owner = holder();
    $privileged = roleWith('super-admin');

    manager($owner)->callAction(TestAction::make('attach')->table(), ['recordId' => $privileged->getKey()]);

    expect($owner->refresh()->hasRole('super-admin'))->toBeFalse();
});

test('assigning a role from the table gives the record everything in it', function (): void {
    editorWho('security/roles.viewAny', 'security/users.update', 'security/users.view');

    $owner = holder();
    $role = roleWith('reader', 'security/users.view');

    manager($owner)
        ->callAction(TestAction::make('attach')->table(), ['recordId' => $role->getKey()])
        ->assertHasNoActionErrors();

    expect($owner->refresh()->hasRole('reader'))->toBeTrue()
        ->and($owner->hasPermissionTo('security/users.view'))->toBeTrue();
});

test('the privileged role cannot be taken away from a screen', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');

    editorWho('security/roles.viewAny', 'security/users.update');

    $owner = holder();
    $ordinary = roleWith('editor');
    $privileged = roleWith('super-admin');
    $owner->assignRole($ordinary);
    $owner->assignRole($privileged);

    manager($owner)
        ->assertActionHidden(TestAction::make('detach')->table($privileged))
        ->assertActionVisible(TestAction::make('detach')->table($ordinary));
});

test('nobody attaches or detaches without being allowed to change the record', function (): void {
    editorWho('security/roles.viewAny');

    $owner = holder();
    $owner->assignRole(roleWith('editor'));

    manager($owner)
        ->assertActionHidden(TestAction::make('attach')->table())
        ->assertActionHidden(TestAction::make('detach')->table(Role::query()->where('name', 'editor')->firstOrFail()));
});
