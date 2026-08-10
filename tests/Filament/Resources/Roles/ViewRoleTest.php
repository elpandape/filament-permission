<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Catalog\AbilityScope;
use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use ElPandaPe\FilamentPermission\Catalog\PermissionLabel;
use ElPandaPe\FilamentPermission\Contracts\DiscoversPermissions;
use ElPandaPe\FilamentPermission\Contracts\LocatesDiscovery;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Pages\ViewRole;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\RoleResource;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Discovery\ThreeOriginLocator;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Models\Security\User;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

final class EmptyCatalogDiscovery implements DiscoversPermissions
{
    public function discover(PermissionCatalog $catalog): void {}
}

final class EmptyCatalogLocator implements LocatesDiscovery
{
    public function locate(?string $identifier): DiscoversPermissions
    {
        return new EmptyCatalogDiscovery;
    }
}

pest()->extend(TestCase::class);

beforeEach(function (): void {
    Artisan::call('filament-permission:sync');
    config()->set('filament-permissions.super_admin.enabled', false);
    config()->set('filament-permissions.super_admin.role');
});

test('it shows every permission the role grants, including the ones the viewer cannot grant', function (): void {
    $editor = User::factory()->create();
    $editor->givePermissionTo('security/users.view');
    actingAs($editor);

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo(['security/users.view', 'security/users.forceDeleteAny']);

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSee('View record')
        ->assertSee('Permanently delete in bulk')
        ->assertSuccessful();
});

test('it groups the full matrix by origin and by entity, and counts what is granted', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo(['security/users.view', 'security/users.forceDeleteAny']);

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('data-tab-key="resource"')
        ->assertSee('2/24')
        ->assertSee('Users')
        ->assertSee('Roles')
        ->assertSeeHtml('data-permission="security/users.view" data-granted="true"')
        ->assertSeeHtml('data-permission="security/users.forceDeleteAny" data-granted="true"')
        ->assertSeeHtml('data-permission="security/users.create" data-granted="false"')
        ->assertSeeHtml('data-permission="security/roles.view" data-granted="false"');
});

test('a custom permission on an entity already declared merges into that card, without a tab of its own', function (): void {
    config()->set('filament-permissions.custom', ['security/users' => ['impersonate']]);
    Artisan::call('filament-permission:sync');

    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo('security/users.impersonate');

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('data-tab-key="resource"')
        ->assertDontSeeHtml('data-tab-key="custom"');
});

test('a custom permission on an entity nothing else declares opens a tab of its own', function (): void {
    config()->set('filament-permissions.custom', ['reports' => ['export']]);
    Artisan::call('filament-permission:sync');

    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo('reports.export');

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('data-tab-key="custom"')
        ->assertSeeHtml('id="permission-card-group-custom"')
        ->assertSee('Reports')
        ->assertSee('able to export');
});

test('a permission no component declares any more is reported apart, by its raw name', function (): void {
    actingAs(User::factory()->create());

    Permission::create(['name' => 'legacy/reports.export', 'guard_name' => 'web']);

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo(['security/users.view', 'legacy/reports.export']);

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSee('Outside the catalogue')
        ->assertSee('legacy/reports.export');
});

test('a role holding nothing but undeclared permissions still shows the full matrix, unmarked', function (): void {
    actingAs(User::factory()->create());

    Permission::create(['name' => 'legacy/reports.export', 'guard_name' => 'web']);

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo('legacy/reports.export');

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSee('Outside the catalogue')
        ->assertSee('legacy/reports.export')
        ->assertSeeHtml('data-tab-key="resource"')
        ->assertSee('0/24')
        ->assertSeeHtml('data-permission="security/users.view" data-granted="false"');
});

test('the privileged role can be looked at even though it cannot be edited', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');

    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSuccessful()
        ->assertSee('This role is not edited from the panel')
        ->assertSee('would not survive the next one');
});

test('the privileged role offers no way out to the edit screen', function (): void {
    config()->set('filament-permissions.super_admin.enabled', true);
    config()->set('filament-permissions.super_admin.role', 'super-admin');

    actingAs(User::factory()->create());

    /** @var Role $privileged */
    $privileged = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
    /** @var Role $ordinary */
    $ordinary = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(ViewRole::class, ['record' => $privileged->getKey()])
        ->assertActionHidden(TestAction::make('edit'));

    livewire(ViewRole::class, ['record' => $ordinary->getKey()])
        ->assertActionVisible(TestAction::make('edit'));
});

test('the role you hold yourself explains why it offers no way out to the edit screen', function (): void {
    $editor = User::factory()->create();
    /** @var Role $own */
    $own = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $editor->assignRole($own);
    actingAs($editor);

    livewire(ViewRole::class, ['record' => $own->getKey()])
        ->assertSee('This is your own role')
        ->assertActionHidden(TestAction::make('edit'));
});

test('the way out to the edit screen is a link and never a mountable edit action', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    /** @var ViewRole $page */
    $page = livewire(ViewRole::class, ['record' => $role->getKey()])->instance();

    $action = $page->getAction('edit');

    expect($action?->getUrl())->toBe(RoleResource::getUrl('edit', ['record' => $role]))
        ->and($action?->hasAction())->toBeFalse();
});

test('entities that declare a single ability are gathered into one card per origin', function (): void {
    app()->bind(LocatesDiscovery::class, ThreeOriginLocator::class);
    Artisan::call('filament-permission:sync');

    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo('reports.view');

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('id="permission-card-grid-resource"')
        ->assertSeeHtml('id="permission-card-group-page"')
        ->assertSeeHtml('id="permission-card-group-widget"')
        ->assertDontSeeHtml('id="permission-card-shop/orders"')
        ->assertDontSeeHtml('id="permission-card-reports"')
        ->assertSeeHtml('data-permission="reports.view" data-granted="true"')
        ->assertSeeHtml('data-permission="sales-chart.view" data-granted="false"');
});

test('a gathered card holding two different abilities names each of them on its row', function (): void {
    config()->set('filament-permissions.custom', ['reports' => ['view'], 'exports' => ['download']]);
    Artisan::call('filament-permission:sync');

    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo('exports.download');

    $page = livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSee('a single action')
        ->assertSeeHtml('data-permission="exports.download" data-granted="true"')
        ->assertSeeHtml('data-permission="reports.view" data-granted="false"');

    expect(mb_substr_count($page->html(), 'fp-single-ability'))->toBe(2);
});

test('the summary breaks what a role holds down by scope instead of by entity', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo(['security/users.view', 'security/users.viewAny', 'security/users.forceDelete']);

    $page = livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('fp-scope-read')
        ->assertSeeHtml('fp-scope-destroy');

    expect($page->html())->toMatch('/fp-scope-count">2<small> \/ 4/')
        ->and($page->html())->toMatch('/fp-scope-count">1<small> \/ 4/');
});

test('a scope the role reaches nothing of keeps its column, so nothing looks undeclared', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo('security/users.view');

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('fp-scope-destroy')
        ->assertSeeHtml('fp-scope-empty');
});

test('the summary carries no bar per entity, which is what stopped it growing with the catalogue', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    $page = livewire(ViewRole::class, ['record' => $role->getKey()]);

    expect($page->html())->not->toContain('fp-summary-bars');
});

test('a role with no permissions shows the full matrix, unmarked, instead of an empty box', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSee('0/24')
        ->assertSee('Users')
        ->assertSee('Roles')
        ->assertSeeHtml('data-permission="security/users.view" data-granted="false"')
        ->assertSeeHtml('data-permission="security/roles.forceDeleteAny" data-granted="false"');
});

test('no header action of the view screen writes, they only lead to a page', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    /** @var ViewRole $page */
    $page = livewire(ViewRole::class, ['record' => $role->getKey()])->instance();

    expect($page->getCachedHeaderActions())->not->toBeEmpty()
        ->and(array_filter(
            $page->getCachedHeaderActions(),
            fn (Action|ActionGroup $action): bool => $action instanceof Action && $action->hasAction(),
        ))->toBeEmpty();
});

test('every card in the matrix is collapsible and carries a stable id', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('id="permission-card-grid-resource"')
        ->assertSeeHtml('fi-collapsible');
});

test('the matrix carries a client-side search box that never binds to Livewire', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('id="permission-matrix-search"')
        ->assertSeeHtml('x-model="query"')
        ->assertSeeHtml('type="search"');
});

test('the collapse-all and expand-all buttons run in the browser and never touch the server', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSee('Collapse all')
        ->assertSee('Expand all')
        ->assertSeeHtml("dispatchEvent(new CustomEvent('collapse-section'")
        ->assertSeeHtml("dispatchEvent(new CustomEvent('expand-section'")
        ->assertDontSeeHtml("mountAction('collapseAllCards'")
        ->assertDontSeeHtml("mountAction('expandAllCards'");
});

test('a tab with few cards opens expanded by default', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(ViewRole::class, ['record' => $role->getKey()])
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

    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('isCollapsed: true');
});

test('the detail draws the same grid as editing, with the same columns and the same marks', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo('security/users.forceDeleteAny');

    $page = livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('id="permission-card-grid-resource"')
        ->assertSeeHtml('fp-grid-scroll')
        ->assertSeeHtml('data-ability="forceDeleteAny" data-bulk="true"')
        ->assertSeeHtml('data-ability="viewAny" data-bulk="false"')
        ->assertSeeHtml('data-permission="security/users.forceDeleteAny" data-granted="true"')
        ->assertSeeHtml('title="Permanently delete in bulk"');

    expect($page->html())->toMatch('/fp-col-name">\s*Permanent\s*</');
});

test('the detail groups and tints its columns by scope, the same way the edit screen does', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('fp-col-group fp-scope-read')
        ->assertSeeHtml('fp-col-group fp-scope-write')
        ->assertSeeHtml('fp-col-group fp-scope-remove')
        ->assertSeeHtml('fp-col-group fp-scope-destroy');
});

test('a group carries its band name, which is what a narrow screen reads instead of the header', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('data-scope="'.PermissionLabel::scope(AbilityScope::Read).'"')
        ->assertSeeHtml('data-scope="'.PermissionLabel::scope(AbilityScope::Destroy).'"');
});

test('a column one row does not declare leaves that row an empty cell, and never an unmarked one', function (): void {
    config()->set('filament-permissions.custom', ['security/users' => ['impersonate']]);
    Artisan::call('filament-permission:sync');

    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    $page = livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSeeHtml('data-ability="impersonate"')
        ->assertSeeHtml('data-permission="security/users.impersonate" data-granted="false"');

    expect(mb_substr_count($page->html(), 'fp-cell-void'))->toBe(1);
});

test('a card badge counts what the role grants out of what the origin declares, mirroring the edit screen', function (): void {
    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo(['security/users.view', 'security/users.update', 'security/users.delete']);

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertSee('3/12');
});

test('an empty catalogue offers no search box and no collapse buttons', function (): void {
    app()->bind(LocatesDiscovery::class, EmptyCatalogLocator::class);
    Artisan::call('filament-permission:sync');

    actingAs(User::factory()->create());

    /** @var Role $role */
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(ViewRole::class, ['record' => $role->getKey()])
        ->assertDontSee('Collapse all')
        ->assertDontSee('Expand all')
        ->assertDontSeeHtml('id="permission-matrix-search"');
});
