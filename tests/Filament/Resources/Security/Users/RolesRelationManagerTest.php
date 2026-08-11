<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Filament\RelationManagers\RolesRelationManager;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users\Pages\EditUser;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Models\Security\User;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Policies\RolePolicy;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Policies\UserPolicy;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Filament\Actions\Testing\TestAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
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

/**
 * What the modal of the «what it carries» action draws.
 *
 * Asked of the mounted action rather than read off the page: Filament renders a modal on
 * the client, so nothing of it reaches the HTML a Livewire test sees, and asserting on
 * that HTML would be asserting on its absence.
 */
function modalOf(User $owner, Role $role): string
{
    /** @var RolesRelationManager $component */
    $component = manager($owner)
        ->mountAction(TestAction::make('permissions')->table($role))
        ->instance();

    /** @var Htmlable $content */
    $content = $component->getMountedAction()?->getModalContent();

    return $content->toHtml();
}

/** One of the row actions, resolved against a record so its closures can be asked. */
function actionOf(User $owner, string $name, Role $role): Filament\Actions\Action
{
    /** @var RolesRelationManager $component */
    $component = manager($owner)->instance();

    $action = $component->getTable()->getAction($name);

    expect($action)->toBeInstanceOf(Filament\Actions\Action::class);

    /** @var Filament\Actions\Action $action */
    return $action->record($role);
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

test('the privileged role is handed on by a holder and by nobody else', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');

    $privileged = roleWith('super-admin');

    // Everything the catalogue has, and still not the role: holding the permissions is
    // not holding the way back in.
    $editor = editorWho('security/roles.viewAny', 'security/users.update');
    $editor->givePermissionTo(Permission::query()->pluck('name')->all());

    $owner = holder();

    manager($owner)->callAction(TestAction::make('attach')->table(), ['recordId' => $privileged->getKey()]);

    expect($owner->refresh()->hasRole('super-admin'))->toBeFalse();

    $editor->assignRole($privileged);

    manager($owner)
        ->callAction(TestAction::make('attach')->table(), ['recordId' => $privileged->getKey()])
        ->assertHasNoActionErrors();

    expect($owner->refresh()->hasRole('super-admin'))->toBeTrue();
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

test('the last holder of the privileged role keeps it, and one of several does not', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');

    $privileged = roleWith('super-admin');

    $editor = editorWho('security/roles.viewAny', 'security/users.update');
    $editor->givePermissionTo(Permission::query()->pluck('name')->all());
    $editor->assignRole($privileged);

    $owner = holder();
    $owner->assignRole($privileged);

    // Two hold it, so this one may lose it.
    manager($owner)->assertActionVisible(TestAction::make('detach')->table($privileged));

    $editor->removeRole($privileged);

    // One left, and nobody takes the way back in away from them.
    manager($owner)->assertActionHidden(TestAction::make('detach')->table($privileged));
});

test('a role the editor could not have handed out cannot be taken back either', function (): void {
    editorWho('security/roles.viewAny', 'security/users.update');

    $owner = holder();
    $beyond = roleWith('mighty', 'security/users.forceDelete');
    $ordinary = roleWith('editor');
    $owner->assignRole($beyond);
    $owner->assignRole($ordinary);

    manager($owner)
        ->assertActionHidden(TestAction::make('detach')->table($beyond))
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

test('it says what a role carries, only what it carries, and in the words the grid uses', function (): void {
    editorWho('security/roles.viewAny', 'security/roles.view', 'security/users.update');

    $owner = holder();
    $owner->assignRole(roleWith('editor', 'security/users.view', 'security/users.forceDelete'));

    expect(modalOf($owner, Role::query()->where('name', 'editor')->firstOrFail()))
        ->toContain('View record')
        ->toContain('Permanently delete')
        ->toContain('security/users')
        // The grid draws every ability and marks the granted ones; this draws the granted
        // ones and nothing else, so an ability the role lacks must not be in the markup.
        ->not->toContain('Create');
});

test('a permission the catalogue does not declare is listed apart, not hidden', function (): void {
    editorWho('security/roles.viewAny', 'security/roles.view', 'security/users.update');

    $owner = holder();
    $role = roleWith('editor');
    $role->givePermissionTo(Permission::create(['name' => 'left-over.thing', 'guard_name' => 'web']));

    $owner->assignRole($role);

    expect(modalOf($owner, $role))
        ->toContain('left-over.thing')
        ->toContain('Outside the catalogue');
});

test('a role that carries nothing says so instead of showing an empty box', function (): void {
    editorWho('security/roles.viewAny', 'security/roles.view', 'security/users.update');

    $owner = holder();
    $owner->assignRole(roleWith('newborn'));

    expect(modalOf($owner, Role::query()->where('name', 'newborn')->firstOrFail()))->toContain('grants nothing yet');
});

test('the link to the role obeys whoever decides who reads a role', function (): void {
    editorWho('security/roles.viewAny', 'security/users.update');

    $owner = holder();
    $owner->assignRole(roleWith('editor'));

    $role = Role::query()->where('name', 'editor')->firstOrFail();

    manager($owner)->assertActionHidden(TestAction::make('view')->table($role));

    editorWho('security/roles.viewAny', 'security/roles.view', 'security/users.update');

    manager($owner)->assertActionVisible(TestAction::make('view')->table($role));
});

test('the two reading actions are icons, and the panel can choose which', function (): void {
    editorWho('security/roles.viewAny', 'security/roles.view', 'security/users.update');

    $owner = holder();
    $owner->assignRole(roleWith('editor'));

    $role = Role::query()->where('name', 'editor')->firstOrFail();

    expect(actionOf($owner, 'view', $role)->getIcon())->toBe(Heroicon::OutlinedEye)
        ->and(actionOf($owner, 'permissions', $role)->getIcon())->toBe(Heroicon::OutlinedKey)
        ->and(actionOf($owner, 'view', $role)->getTooltip())->toBe('Open the role');

    config()->set('filament-permissions.relation.view_icon', 'heroicon-o-finger-print');
    config()->set('filament-permissions.relation.permissions_icon', 'heroicon-o-lock-closed');

    expect(actionOf($owner, 'view', $role)->getIcon())->toBe('heroicon-o-finger-print')
        ->and(actionOf($owner, 'permissions', $role)->getIcon())->toBe('heroicon-o-lock-closed');
});

test('a configuration published before those keys existed keeps its icons', function (): void {
    editorWho('security/roles.viewAny', 'security/roles.view', 'security/users.update');

    $owner = holder();
    $owner->assignRole(roleWith('editor'));

    config()->set('filament-permissions.relation');

    $role = Role::query()->where('name', 'editor')->firstOrFail();

    expect(actionOf($owner, 'view', $role)->getIcon())->toBe(Heroicon::OutlinedEye)
        ->and(actionOf($owner, 'permissions', $role)->getIcon())->toBe(Heroicon::OutlinedKey);
});
