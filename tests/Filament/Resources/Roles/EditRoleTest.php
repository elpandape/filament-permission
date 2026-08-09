<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Catalog\EntityOrigin;
use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use ElPandaPe\FilamentPermission\Contracts\DiscoversPermissions;
use ElPandaPe\FilamentPermission\Contracts\LocatesDiscovery;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Pages\EditRole;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\RoleResource;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Schemas\RoleForm;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Discovery\ThreeOriginLocator;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Models\Security\User;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\ViewException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

final class DottedEntityDiscovery implements DiscoversPermissions
{
    public function discover(PermissionCatalog $catalog): void
    {
        $catalog->add(new Entity('shop.orders', 'Orders'), new Ability('viewAny'));
    }
}

final class DottedEntityLocator implements LocatesDiscovery
{
    public function locate(?string $identifier): DiscoversPermissions
    {
        return new DottedEntityDiscovery;
    }
}

final class SingleEntityDiscovery implements DiscoversPermissions
{
    public function discover(PermissionCatalog $catalog): void
    {
        $catalog->add(new Entity('reports', 'Reports', EntityOrigin::Page), new Ability('view'));
    }
}

final class SingleEntityLocator implements LocatesDiscovery
{
    public function locate(?string $identifier): DiscoversPermissions
    {
        return new SingleEntityDiscovery;
    }
}

pest()->extend(TestCase::class);

beforeEach(function (): void {
    Artisan::call('filament-permission:sync');
});

test('the edit screen carries no header action and no relation manager to mount', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    /** @var EditRole $page */
    $page = livewire(EditRole::class, ['record' => $role->getKey()])->instance();

    expect($page->getCachedHeaderActions())->toBeEmpty()
        ->and(RoleResource::getRelations())->toBeEmpty();
});

test('it only offers permissions the editor already holds', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    expect(array_keys(RoleForm::grantable()))->toBe(['security/users.view']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSuccessful();
});

test('it opens with the grantable permissions the role already has ticked', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo(['security/users.view', 'security/users.forceDeleteAny']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertFormSet(['permissions' => ['security/users' => ['security/users.view']]]);
});

test('nobody can grant a permission they do not hold', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->fillForm(['permissions' => ['security/users' => ['security/users.view', 'security/users.forceDeleteAny']]])
        ->call('save')
        ->assertHasFormErrors();

    expect($role->fresh()?->permissions)->toBeEmpty();
});

test('saving does not remove permissions the form never showed', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo('security/users.forceDeleteAny');

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->fillForm(['permissions' => ['security/users' => ['security/users.view']]])
        ->call('save');

    expect($role->fresh()?->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['security/users.forceDeleteAny', 'security/users.view']);
});

test('a permission that is not in the catalogue is refused', function (): void {
    $editor = User::factory()->create();
    Permission::create(['name' => 'smuggled.everything', 'guard_name' => 'web']);
    $editor->givePermissionTo(['security/users.view', 'smuggled.everything']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    expect(RoleForm::grantable())->not->toHaveKey('smuggled.everything');

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->fillForm(['permissions' => ['security/users' => ['smuggled.everything']]])
        ->call('save')
        ->assertHasFormErrors();

    expect($role->fresh()?->permissions)->toBeEmpty();
});

test('the privileged role cannot be edited from the screen', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');

    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertForbidden();
});

test('an ordinary role is still editable while the privileged one is configured', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');

    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSuccessful();
});

test('nobody can edit the role they themselves hold', function (): void {
    $editor = User::factory()->create();
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $editor->assignRole($role);
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertForbidden();
});

test('a role already carrying the privileged name in another case is still protected', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');

    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    $role = Role::create(['name' => 'Super-Admin', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertForbidden();
});

test('nobody can rename an ordinary role into the privileged name', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');

    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->fillForm(['name' => 'super-admin'])
        ->call('save')
        ->assertHasFormErrors(['name']);

    expect($role->fresh()?->name)->toBe('editor');
});

test('the matrix opens a tab per origin and names every box it draws', function (): void {
    app()->bind(LocatesDiscovery::class, ThreeOriginLocator::class);
    Artisan::call('filament-permission:sync');

    $editor = User::factory()->create();
    $editor->givePermissionTo(['shop/orders.viewAny', 'shop/orders.update', 'reports.view', 'sales-chart.view']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    $page = livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('data-tab-key="resource"')
        ->assertSee('Pages')
        ->assertSee('Widgets')
        ->assertSee('Orders')
        ->assertSee('Reports')
        ->assertSee('Sales chart')
        ->assertSeeHtml('title="View list"');

    expect($page->html())->toMatch('/fp-col-name">\s*Edit\s*</');
});

test('the resources tab is a grid, whose columns carry the short word and keep the sentence on hover', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo(Permission::query()->where('name', 'like', 'security/users.%')->pluck('name')->all());
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    $page = livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('id="permission-card-grid-resource"')
        ->assertSeeHtml('data-ability="forceDeleteAny"')
        ->assertSeeHtml('title="Permanently delete in bulk"');

    expect($page->html())->toMatch('/fp-col-name">\s*Permanent\s*</');
});

test('the three abilities that act on every record at once are marked, and viewAny is not', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo(Permission::query()->where('name', 'like', 'security/users.%')->pluck('name')->all());
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('data-ability="deleteAny" data-bulk="true"')
        ->assertSeeHtml('data-ability="restoreAny" data-bulk="true"')
        ->assertSeeHtml('data-ability="forceDeleteAny" data-bulk="true"')
        ->assertSeeHtml('data-ability="viewAny" data-bulk="false"')
        ->assertSeeHtml('data-ability="delete" data-bulk="false"');
});

test('the columns are grouped and tinted by scope, so a whole column reads as irreversible at once', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo(Permission::query()->where('name', 'like', 'security/users.%')->pluck('name')->all());
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('fp-col-group fp-scope-read')
        ->assertSeeHtml('fp-col-group fp-scope-write')
        ->assertSeeHtml('fp-col-group fp-scope-remove')
        ->assertSeeHtml('fp-col-group fp-scope-destroy')
        ->assertSee('irreversible');
});

test('the grid rows are the entities, each one still a checkbox list of its own', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo(['security/users.view', 'security/roles.viewAny']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('id="permission-card-grid-resource"')
        ->assertSee('security/users')
        ->assertSee('security/roles')
        ->fillForm(['permissions' => ['security/users' => ['security/users.view'], 'security/roles' => []]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($role->fresh()?->permissions->pluck('name')->all())->toBe(['security/users.view']);
});

test('a column one row does not declare leaves that row an empty cell instead of a box', function (): void {
    config()->set('filament-permissions.custom', ['security/users' => ['impersonate']]);
    Artisan::call('filament-permission:sync');

    $editor = User::factory()->create();
    $editor->givePermissionTo(Permission::query()->pluck('name')->all());
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    $page = livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('data-ability="impersonate"')
        ->assertSeeHtml('fp-col-group fp-scope-other');

    expect(mb_substr_count($page->html(), 'fp-cell-void'))->toBe(1);
});

test('pages and widgets keep the gathered list, because a grid of one column is a list already', function (): void {
    app()->bind(LocatesDiscovery::class, ThreeOriginLocator::class);
    Artisan::call('filament-permission:sync');

    $editor = User::factory()->create();
    $editor->givePermissionTo(['reports.view', 'sales-chart.view']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    $page = livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('id="permission-card-group-page"')
        ->assertSeeHtml('id="permission-card-group-widget"')
        ->assertDontSeeHtml('id="permission-card-grid-page"')
        ->assertDontSeeHtml('id="permission-card-grid-widget"');

    expect($page->html())->toContain('fp-single-row');
});

test('a custom entity of two abilities keeps the banded card, because no other row shares its abilities', function (): void {
    config()->set('filament-permissions.custom', ['billing' => ['view', 'export']]);
    Artisan::call('filament-permission:sync');

    $editor = User::factory()->create();
    $editor->givePermissionTo(['billing.view', 'billing.export']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    $page = livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('id="permission-card-billing"')
        ->assertDontSeeHtml('id="permission-card-grid-custom"');

    expect($page->html())->toContain('fp-bands');
});

test('an origin the editor can grant nothing from gets no tab of its own', function (): void {
    app()->bind(LocatesDiscovery::class, ThreeOriginLocator::class);
    Artisan::call('filament-permission:sync');

    $editor = User::factory()->create();
    $editor->givePermissionTo('reports.view');
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSee('Pages')
        ->assertDontSeeHtml('data-tab-key="resource"')
        ->assertDontSee('Widgets')
        ->assertDontSee('Orders');
});

test('it opens with every group filled, and saving without touching anything changes nothing', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo(['security/users.view', 'security/users.update', 'security/roles.viewAny']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo(['security/users.view', 'security/roles.viewAny']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertFormSet([
            'permissions' => [
                'security/users' => ['security/users.view'],
                'security/roles' => ['security/roles.viewAny'],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($role->fresh()?->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['security/roles.viewAny', 'security/users.view']);
});

test('an entity key with a dot is refused before it can reach the screen', function (): void {
    app()->bind(LocatesDiscovery::class, DottedEntityLocator::class);

    actingAs(User::factory()->create());

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    expect(fn (): mixed => RoleForm::stateFor([]))
        ->toThrow(InvalidArgumentException::class, 'The entity key [shop.orders] cannot contain a dot.')
        ->and(fn (): mixed => livewire(EditRole::class, ['record' => $role->getKey()]))->toThrow(ViewException::class, 'The entity key [shop.orders] cannot contain a dot.');
});

test('a custom permission on an entity already declared merges into that card, without a tab of its own', function (): void {
    config()->set('filament-permissions.custom', ['security/users' => ['impersonate']]);
    Artisan::call('filament-permission:sync');

    $editor = User::factory()->create();
    $editor->givePermissionTo(['security/users.view', 'security/users.impersonate']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('data-tab-key="resource"')
        ->assertDontSeeHtml('data-tab-key="custom"');

    expect(array_keys(RoleForm::grantable()))->toBe(['security/users.view', 'security/users.impersonate']);
});

test('a custom permission on an entity nothing else declares opens a tab of its own', function (): void {
    config()->set('filament-permissions.custom', ['reports' => ['export']]);
    Artisan::call('filament-permission:sync');

    $editor = User::factory()->create();
    $editor->givePermissionTo('reports.export');
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('data-tab-key="custom"')
        ->assertSeeHtml('id="permission-card-group-custom"')
        ->assertSee('Reports')
        ->assertSee('able to export');
});

test('a malformed custom entity key is refused before it can reach the screen', function (): void {
    config()->set('filament-permissions.custom', ['shop.orders' => ['approve']]);

    actingAs(User::factory()->create());

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    expect(fn (): mixed => RoleForm::stateFor([]))
        ->toThrow(InvalidArgumentException::class, 'The entity key [shop.orders] cannot contain a dot.')
        ->and(fn (): mixed => livewire(EditRole::class, ['record' => $role->getKey()]))->toThrow(ViewException::class, 'The entity key [shop.orders] cannot contain a dot.');
});

test('a malformed custom entity key does not take the screen down in production', function (): void {
    $this->app->detectEnvironment(fn (): string => 'production');
    config()->set('filament-permissions.custom', ['shop.orders' => ['approve']]);

    actingAs(User::factory()->create());

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSuccessful();
});

test('two origins worded the same still get a tab each', function (): void {
    config()->set('filament-permissions.labels.origins', [
        'resource' => 'All',
        'page' => 'All',
        'widget' => 'All',
    ]);

    app()->bind(LocatesDiscovery::class, ThreeOriginLocator::class);
    Artisan::call('filament-permission:sync');

    $editor = User::factory()->create();
    $editor->givePermissionTo(['shop/orders.viewAny', 'reports.view', 'sales-chart.view']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('data-tab-key="resource"')
        ->assertSeeHtml('data-tab-key="page"')
        ->assertSeeHtml('data-tab-key="widget"');
});

test('the screen says so when it is showing less than the panel declares', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSee('This is not everything the panel declares')
        ->assertSee('The only permission you hold is shown, out of the 24 that exist.')
        ->assertSee('The other 23 do not appear because you cannot grant them');
});

test('it says it in the singular when a single permission is missing', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo(Permission::query()->where('name', '!=', 'security/roles.replicate')->pluck('name')->all());
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSee('The 23 permissions you hold are shown, out of the 24 that exist.')
        ->assertSee('The other one does not appear because you cannot grant it');
});

test('it says it in the singular when the panel declares a single permission', function (): void {
    app()->bind(LocatesDiscovery::class, SingleEntityLocator::class);
    Artisan::call('filament-permission:sync');

    actingAs(User::factory()->create());

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSee('This panel declares a single permission and you hold none of them');
});

test('the screen says nothing about being partial when it is showing everything', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo(Permission::query()->pluck('name')->all());
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertDontSee('This is not everything the panel declares');
});

test('an editor who can grant nothing gets an explanation instead of an empty matrix', function (): void {
    actingAs(User::factory()->create());

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSee('There is no permission you can grant')
        ->assertDontSee('Grant all permissions');
});

test('marking everything marks every box the matrix draws and not one more', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo(['security/users.view', 'security/roles.viewAny']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->callAction(TestAction::make('grantAll')->schemaComponent())
        ->assertFormSet([
            'permissions' => [
                'security/users' => ['security/users.view'],
                'security/roles' => ['security/roles.viewAny'],
            ],
        ]);
});

test('unmarking everything empties every group without dropping one', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo(['security/users.view', 'security/roles.viewAny']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo(['security/users.view', 'security/roles.viewAny']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->callAction(TestAction::make('revokeAll')->schemaComponent())
        ->assertFormSet([
            'permissions' => [
                'security/users' => [],
                'security/roles' => [],
            ],
        ]);
});

test('marking everything and saving grants exactly what the editor holds', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo(['security/users.view', 'security/roles.viewAny']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->callAction(TestAction::make('grantAll')->schemaComponent())
        ->call('save')
        ->assertHasNoFormErrors();

    expect($role->fresh()?->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['security/roles.viewAny', 'security/users.view']);
});

test('a permission dropped into the wrong group is refused all the same', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo(['security/users.view', 'security/roles.viewAny']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->fillForm(['permissions' => ['security/roles' => ['security/users.view']]])
        ->call('save')
        ->assertHasFormErrors();

    expect($role->fresh()?->permissions)->toBeEmpty();
});

test('it renames a role without touching its permissions', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo('security/users.view');

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->fillForm(['name' => 'redactor'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($role->fresh()?->name)->toBe('redactor')
        ->and($role->fresh()?->permissions->pluck('name')->all())->toBe(['security/users.view']);
});

test('every card in the matrix is collapsible and carries a stable id', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('id="permission-card-grid-resource"')
        ->assertSeeHtml('fi-collapsible');
});

test('the matrix carries a client-side search box that never binds to Livewire', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('id="permission-matrix-search"')
        ->assertSeeHtml('x-model="query"')
        ->assertSeeHtml('type="search"');
});

test('the collapse-all and expand-all buttons run in the browser and never touch the server', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSee('Collapse all')
        ->assertSee('Expand all')
        ->assertSeeHtml("dispatchEvent(new CustomEvent('collapse-section'")
        ->assertSeeHtml("dispatchEvent(new CustomEvent('expand-section'")
        ->assertDontSeeHtml("mountAction('collapseAllCards'")
        ->assertDontSeeHtml("mountAction('expandAllCards'");
});

test('a tab with few cards opens expanded by default', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertDontSeeHtml('isCollapsed: true');
});

test('a tab collapses its cards by default once it holds more than the threshold', function (): void {
    config()->set('filament-permissions.custom', [
        'custom/one' => ['view', 'update'],
        'custom/two' => ['view', 'update'],
        'custom/three' => ['view', 'update'],
        'custom/four' => ['view', 'update'],
        'custom/five' => ['view', 'update'],
        'custom/six' => ['view', 'update'],
        'custom/seven' => ['view', 'update'],
    ]);
    Artisan::call('filament-permission:sync');

    $editor = User::factory()->create();
    $editor->givePermissionTo(Permission::query()->where('name', 'like', 'custom/%')->pluck('name')->all());
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('isCollapsed: true');
});

test('entities that declare a single ability are gathered into one card per origin', function (): void {
    app()->bind(LocatesDiscovery::class, ThreeOriginLocator::class);
    Artisan::call('filament-permission:sync');

    $editor = User::factory()->create();
    $editor->givePermissionTo(['shop/orders.viewAny', 'shop/orders.update', 'reports.view', 'sales-chart.view']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('id="permission-card-grid-resource"')
        ->assertSeeHtml('id="permission-card-group-page"')
        ->assertSeeHtml('id="permission-card-group-widget"')
        ->assertDontSeeHtml('id="permission-card-shop/orders"')
        ->assertDontSeeHtml('id="permission-card-reports"')
        ->assertDontSeeHtml('id="permission-card-sales-chart"');
});

test('a gathered card names its ability once instead of once per row', function (): void {
    app()->bind(LocatesDiscovery::class, ThreeOriginLocator::class);
    Artisan::call('filament-permission:sync');

    $editor = User::factory()->create();
    $editor->givePermissionTo(['reports.view', 'sales-chart.view']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    $page = livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSee('able to view record')
        ->assertSee('Reports');

    expect(mb_substr_count($page->html(), 'fp-single-ability'))->toBe(0);
});

test('a gathered card holding two different abilities names each of them on its row', function (): void {
    config()->set('filament-permissions.custom', ['reports' => ['view'], 'exports' => ['download']]);
    Artisan::call('filament-permission:sync');

    $editor = User::factory()->create();
    $editor->givePermissionTo(['reports.view', 'exports.download']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    $page = livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSee('a single action');

    expect(mb_substr_count($page->html(), 'fp-single-ability'))->toBe(2);
});

test('a gathered row keeps its own state path, so the shape the form writes never changed', function (): void {
    app()->bind(LocatesDiscovery::class, ThreeOriginLocator::class);
    Artisan::call('filament-permission:sync');

    $editor = User::factory()->create();
    $editor->givePermissionTo(['reports.view', 'sales-chart.view']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->fillForm(['permissions' => ['reports' => ['reports.view'], 'sales-chart' => []]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($role->fresh()?->permissions->pluck('name')->all())->toBe(['reports.view']);
});

test('the collapse-all button addresses the gathered card and the grid alike', function (): void {
    app()->bind(LocatesDiscovery::class, ThreeOriginLocator::class);
    Artisan::call('filament-permission:sync');

    $editor = User::factory()->create();
    $editor->givePermissionTo(['shop/orders.viewAny', 'shop/orders.update', 'reports.view']);
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    $page = livewire(EditRole::class, ['record' => $role->getKey()]);

    expect($page->html())->toContain('permission-card-group-page')
        ->and($page->html())->toContain('permission-card-grid-resource');
});

test('a row tally counts what the role already grants out of what the editor can offer', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo(Permission::query()->where('name', 'like', 'security/users.%')->pluck('name')->all());
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo(['security/users.view', 'security/users.update', 'security/users.delete']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSee('3/12');
});

test('saving keeps what a card held even when it defaulted to collapsed', function (): void {
    config()->set('filament-permissions.custom', [
        'custom/one' => ['view', 'update'],
        'custom/two' => ['view', 'update'],
        'custom/three' => ['view', 'update'],
        'custom/four' => ['view', 'update'],
        'custom/five' => ['view', 'update'],
        'custom/six' => ['view', 'update'],
        'custom/seven' => ['view', 'update'],
    ]);
    Artisan::call('filament-permission:sync');

    $editor = User::factory()->create();
    $editor->givePermissionTo(Permission::query()->where('name', 'like', 'custom/%')->pluck('name')->all());
    actingAs($editor);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('isCollapsed: true')
        ->fillForm(['permissions' => ['custom/one' => ['custom/one.view'], 'custom/two' => ['custom/two.view']]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($role->fresh()?->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['custom/one.view', 'custom/two.view']);
});
