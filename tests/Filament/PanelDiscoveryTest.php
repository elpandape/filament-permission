<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Catalog\EntityCollision;
use ElPandaPe\FilamentPermission\Catalog\EntityOrigin;
use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use ElPandaPe\FilamentPermission\Contracts\DefinesPermissions;
use ElPandaPe\FilamentPermission\Filament\PanelDiscovery;
use ElPandaPe\FilamentPermission\Tests\Filament\Fixtures\Reports\Overview as ReportsOverview;
use ElPandaPe\FilamentPermission\Tests\Filament\Fixtures\Users\Overview as UsersOverview;
use ElPandaPe\FilamentPermission\Tests\Fixtures\Filament\Resources\Security\Users\UserResource;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Pages\PageConfiguration;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Resources\ResourceConfiguration;
use Filament\Widgets\Widget;
use Filament\Widgets\WidgetConfiguration;

pest()->extend(TestCase::class);

final class ConfiguredResource extends Resource
{
    protected static ?string $slug = 'configured-resources';

    protected static ?string $breadcrumb = 'Configured resources';
}

final class ConfiguredPage extends Page {}

final class ConfiguredWidget extends Widget {}

final class SelfDescribingPage extends Page implements DefinesPermissions
{
    public static function permissionEntity(): Entity
    {
        return new Entity('custom-entity', 'Custom entity');
    }

    /** @return array<int, Ability> */
    public static function permissionAbilities(): array
    {
        return [new Ability('custom-ability')];
    }
}

test('it derives an entity from every resource registered in the panel', function (): void {
    $catalog = new PermissionCatalog;

    new PanelDiscovery(Filament::getPanel('admin'))->discover($catalog);

    expect($catalog->has('security/users.viewAny'))->toBeTrue()
        ->and($catalog->has('security/users.update'))->toBeTrue()
        ->and($catalog->has('security/users.forceDeleteAny'))->toBeTrue();
});

test('it uses the resource slug and not the model basename', function (): void {
    $catalog = new PermissionCatalog;

    new PanelDiscovery(Filament::getPanel('admin'))->discover($catalog);

    expect(UserResource::getSlug())->toBe('security/users')
        ->and($catalog->has('users.viewAny'))->toBeFalse();
});

test('it gives every standalone page a single view ability', function (): void {
    config()->set('filament-permissions.discovery.exclude', []);
    $catalog = new PermissionCatalog;

    new PanelDiscovery(Filament::getPanel('admin'))->discover($catalog);

    expect($catalog->has('dashboard.view'))->toBeTrue()
        ->and($catalog->abilitiesFor('dashboard'))->toHaveCount(1);
});

test('excluded classes produce no permission at all', function (): void {
    config()->set('filament-permissions.discovery.exclude', [\Filament\Pages\Dashboard::class]);
    $catalog = new PermissionCatalog;

    new PanelDiscovery(Filament::getPanel('admin'))->discover($catalog);

    expect($catalog->has('dashboard.view'))->toBeFalse();
});

test('it also discovers resources and pages registered through their configuration channel', function (): void {
    $panel = Panel::make()->id('configuration-channel');
    $panel->resources([ResourceConfiguration::make(ConfiguredResource::class, 'default')]);
    $panel->pages([PageConfiguration::make(ConfiguredPage::class, 'default')]);

    $catalog = new PermissionCatalog;

    new PanelDiscovery($panel)->discover($catalog);

    expect($catalog->has('configured-resources.viewAny'))->toBeTrue()
        ->and($catalog->has('configured-page.view'))->toBeTrue();
});

test('it normalizes widgets registered through a WidgetConfiguration', function (): void {
    $panel = Panel::make()->id('widget-configuration');
    $panel->widgets([new WidgetConfiguration(ConfiguredWidget::class)]);

    $catalog = new PermissionCatalog;

    new PanelDiscovery($panel)->discover($catalog);

    expect($catalog->has('configured-widget.view'))->toBeTrue();
});

test('it lets a component declare its own permission entity and abilities', function (): void {
    $panel = Panel::make()->id('self-describing-component');
    $panel->pages([SelfDescribingPage::class]);

    $catalog = new PermissionCatalog;

    new PanelDiscovery($panel)->discover($catalog);

    expect($catalog->has('custom-entity.custom-ability'))->toBeTrue()
        ->and($catalog->has('self-describing-page.view'))->toBeFalse();
});

test('it records where every entity came from', function (): void {
    $panel = Panel::make()->id('origins');
    $panel->resources([ConfiguredResource::class]);
    $panel->pages([ConfiguredPage::class]);
    $panel->widgets([ConfiguredWidget::class]);

    $catalog = new PermissionCatalog;

    new PanelDiscovery($panel)->discover($catalog);

    expect($catalog->entities()['configured-resources']->origin)->toBe(EntityOrigin::Resource)
        ->and($catalog->entities()['configured-page']->origin)->toBe(EntityOrigin::Page)
        ->and($catalog->entities()['configured-widget']->origin)->toBe(EntityOrigin::Widget);
});

test('a component that declares its own entity is still placed by whoever found it', function (): void {
    $panel = Panel::make()->id('self-describing-origin');
    $panel->pages([SelfDescribingPage::class]);

    $catalog = new PermissionCatalog;

    new PanelDiscovery($panel)->discover($catalog);

    expect($catalog->entities()['custom-entity']->origin)->toBe(EntityOrigin::Page);
});

test('it throws when two pages in different namespaces share a class basename', function (): void {
    $panel = Panel::make()->id('namesake-collision');
    $panel->pages([ReportsOverview::class, UsersOverview::class]);

    $catalog = new PermissionCatalog;

    new PanelDiscovery($panel)->discover($catalog);
})->throws(EntityCollision::class);

test('it folds a custom permission into the resource it just discovered', function (): void {
    config()->set('filament-permissions.custom', ['security/users' => ['impersonate']]);

    $catalog = new PermissionCatalog;

    new PanelDiscovery(Filament::getPanel('admin'))->discover($catalog);

    expect($catalog->has('security/users.impersonate'))->toBeTrue()
        ->and($catalog->entities()['security/users']->origin)->toBe(EntityOrigin::Resource);
});

test('it opens a card of its own for a custom permission no resource, page or widget declares', function (): void {
    config()->set('filament-permissions.custom', ['reports' => ['export']]);

    $catalog = new PermissionCatalog;

    new PanelDiscovery(Filament::getPanel('admin'))->discover($catalog);

    expect($catalog->has('reports.export'))->toBeTrue()
        ->and($catalog->entities()['reports']->origin)->toBe(EntityOrigin::Custom);
});
