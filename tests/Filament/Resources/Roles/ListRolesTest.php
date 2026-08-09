<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Pages\ListRoles;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\RoleResource;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Models\Security\User;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

class RolePolicyRefusingView
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Role $record): bool
    {
        return false;
    }
}

pest()->extend(TestCase::class);

beforeEach(function (): void {
    Artisan::call('filament-permission:sync');
    config()->set('filament-permissions.super_admin.enabled', false);
    config()->set('filament-permissions.super_admin.role');
});

test('it lists the roles with their permission count', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(ListRoles::class)
        ->assertCanSeeTableRecords([$role])
        ->assertSee('editor');
});

test('it offers the create action', function (): void {
    actingAs(User::factory()->create());

    livewire(ListRoles::class)
        ->assertActionVisible(TestAction::make('create'));
});

test('no header action of the list writes, they only lead to a page', function (): void {
    actingAs(User::factory()->create());

    /** @var ListRoles $page */
    $page = livewire(ListRoles::class)->instance();

    expect($page->getCachedHeaderActions())->not->toBeEmpty()
        ->and(array_filter(
            $page->getCachedHeaderActions(),
            fn (Action|ActionGroup $action): bool => $action instanceof Action && $action->hasAction(),
        ))->toBeEmpty();
});

test('the create action leads to the create page instead of writing', function (): void {
    actingAs(User::factory()->create());

    /** @var ListRoles $page */
    $page = livewire(ListRoles::class)->instance();

    $action = $page->getAction('create');

    expect($action?->getUrl())->toBe(RoleResource::getUrl('create'))
        ->and($action?->hasAction())->toBeFalse();
});

test('a hand made request cannot create a role through the header action', function (): void {
    $creator = User::factory()->create();
    $creator->givePermissionTo('security/users.view');
    actingAs($creator);

    livewire(ListRoles::class)
        ->call('mountAction', 'create')
        ->set('mountedActions.0.data.name', 'smuggled')
        ->call('callMountedAction');

    expect(Role::query()->where('name', 'smuggled')->exists())->toBeFalse();
});

test('the privileged role offers no delete, and its row still leads to the view screen', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');

    actingAs(User::factory()->create());

    /** @var Role $privileged */
    $privileged = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
    /** @var Role $ordinary */
    $ordinary = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    /** @var ListRoles $page */
    $page = livewire(ListRoles::class)
        ->assertActionHidden(TestAction::make('delete')->table($privileged))
        ->assertActionVisible(TestAction::make('delete')->table($ordinary))
        ->instance();

    expect($page->getTable()->getRecordUrl($privileged))
        ->toBe(RoleResource::getUrl('view', ['record' => $privileged]))
        ->and($page->getTable()->getRecordUrl($ordinary))
        ->toBe(RoleResource::getUrl('view', ['record' => $ordinary]));
});

test('a role already carrying the privileged name in another case cannot be deleted', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');

    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'Super-Admin', 'guard_name' => 'web']);

    livewire(ListRoles::class)
        ->assertActionHidden(TestAction::make('delete')->table($role))
        ->call('mountAction', 'delete', [], ['table' => true, 'recordKey' => (string) $role->id])
        ->call('callMountedAction');

    expect(Role::query()->whereKey($role->getKey())->exists())->toBeTrue();
});

test('the table never offers a mountable edit action, only a link', function (): void {
    actingAs(User::factory()->create());

    /** @var ListRoles $page */
    $page = livewire(ListRoles::class)->instance();

    expect($page->getTable()->getAction('edit'))->toBeNull()
        ->and(array_keys($page->getTable()->getFlatActions()))->toBe(['delete']);
});

test('with no privileged role configured every role offers delete', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);

    /** @var ListRoles $page */
    $page = livewire(ListRoles::class)
        ->assertActionVisible(TestAction::make('delete')->table($role))
        ->instance();

    expect($page->getTable()->getRecordUrl($role))
        ->toBe(RoleResource::getUrl('view', ['record' => $role]));
});

test('the role you hold yourself offers no delete', function (): void {
    $editor = User::factory()->create();
    /** @var Role $own */
    $own = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    /** @var Role $other */
    $other = Role::create(['name' => 'reviewer', 'guard_name' => 'web']);
    $editor->assignRole($own);
    actingAs($editor);

    /** @var ListRoles $page */
    $page = livewire(ListRoles::class)
        ->assertActionHidden(TestAction::make('delete')->table($own))
        ->assertActionVisible(TestAction::make('delete')->table($other))
        ->instance();

    expect($page->getTable()->getRecordUrl($own))
        ->toBe(RoleResource::getUrl('view', ['record' => $own]));
});

test('a role holding a permission the viewer cannot see offers no delete', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo('security/users.forceDeleteAny');

    livewire(ListRoles::class)
        ->assertActionHidden(TestAction::make('delete')->table($role));
});

test('a role whose permissions the viewer can all see is deleted from the table', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo('security/users.view');

    livewire(ListRoles::class)
        ->call('mountAction', 'delete', [], ['table' => true, 'recordKey' => (string) $role->id])
        ->call('callMountedAction');

    expect(Role::query()->whereKey($role->getKey())->exists())->toBeFalse();
});

test('a hand made request cannot delete a role holding a permission the viewer cannot see', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo('security/users.forceDeleteAny');

    livewire(ListRoles::class)
        ->call('mountAction', 'delete', [], ['table' => true, 'recordKey' => (string) $role->id])
        ->call('callMountedAction');

    expect(Role::query()->whereKey($role->getKey())->exists())->toBeTrue();
});

test('a hand made request cannot delete the role the viewer holds', function (): void {
    $editor = User::factory()->create();
    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $editor->assignRole($role);
    actingAs($editor);

    livewire(ListRoles::class)
        ->call('mountAction', 'delete', [], ['table' => true, 'recordKey' => (string) $role->id])
        ->call('callMountedAction');

    expect(Role::query()->whereKey($role->getKey())->exists())->toBeTrue();
});

test('a hand made request cannot delete the privileged role', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');

    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);

    livewire(ListRoles::class)
        ->call('mountAction', 'delete', [], ['table' => true, 'recordKey' => (string) $role->id])
        ->call('callMountedAction');

    expect(Role::query()->whereKey($role->getKey())->exists())->toBeTrue();
});

test('the table offers no bulk actions, because they would never ask the per record guards', function (): void {
    actingAs(User::factory()->create());

    /** @var ListRoles $page */
    $page = livewire(ListRoles::class)->instance();

    expect($page->getTable()->getFlatBulkActions())->toBeEmpty()
        ->and($page->getTable()->getToolbarActions())->toBeEmpty();
});

test('a row the viewer is not allowed to open leads nowhere at all', function (): void {
    Gate::policy(Role::class, RolePolicyRefusingView::class);

    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    /** @var ListRoles $page */
    $page = livewire(ListRoles::class)->instance();

    expect($page->getTable()->getRecordUrl($role))->toBeNull();
});

test('the list heading and the navigation entry name the resource in the words the package ships', function (): void {
    actingAs(User::factory()->create());

    livewire(ListRoles::class)->assertSee('Roles');

    expect(RoleResource::getNavigationLabel())->toBe('Roles')
        ->and(RoleResource::getBreadcrumb())->toBe('Roles');
});

test('the plural label is a translation of its own instead of an English pluralisation of the singular', function (): void {
    Lang::addLines([
        'roles.resource.model_label' => 'profile',
        'roles.resource.plural_model_label' => 'profile list',
    ], 'en', 'filament-permissions');

    actingAs(User::factory()->create());

    livewire(ListRoles::class)->assertSee('Profile List');

    expect(RoleResource::getNavigationLabel())->toBe('Profile List')
        ->and(RoleResource::getBreadcrumb())->toBe('Profile List');
});
