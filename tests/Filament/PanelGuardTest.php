<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Contracts\DefinesPermissions;
use ElPandaPe\FilamentPermission\Filament\PanelGuard;
use ElPandaPe\FilamentPermission\Filament\UndeclaredComponent;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Pages\PageConfiguration;
use Filament\Panel;
use Filament\Widgets\Widget;
use Filament\Widgets\WidgetConfiguration;

pest()->extend(TestCase::class);

final class PanelGuardExcludedPage extends Page {}

final class PanelGuardSelfDescribingPage extends Page implements DefinesPermissions
{
    public static function permissionEntity(): Entity
    {
        return new Entity('panel-guard-self-describing-page', 'Panel guard self describing page');
    }

    /** @return array<int, Ability> */
    public static function permissionAbilities(): array
    {
        return [new Ability('view')];
    }
}

final class PanelGuardWidget extends Widget {}

test('it accepts a panel whose pages and widgets all declare their permission', function (): void {
    $panel = Filament::getPanel('admin');

    expect(function () use ($panel): void {
        new PanelGuard($panel)->enforce();
    })->not->toThrow(UndeclaredComponent::class);
});

test('it does nothing when every page is excluded or declares its own permission', function (): void {
    config()->set('filament-permissions.discovery.exclude', [PanelGuardExcludedPage::class]);
    $panel = Panel::make()->id('panel-guard-compliant')
        ->pages([PanelGuardExcludedPage::class, PanelGuardSelfDescribingPage::class]);

    expect(function () use ($panel): void {
        new PanelGuard($panel)->enforce();
    })->not->toThrow(UndeclaredComponent::class);
});

test('it throws when a page declares nothing', function (): void {
    $panel = Panel::make()->id('panel-guard-undeclared-page');
    $panel->pages([PanelGuardExcludedPage::class]);

    new PanelGuard($panel)->enforce();
})->throws(UndeclaredComponent::class, PanelGuardExcludedPage::class);

test('it throws in production too, where the runtime gate would have denied instead', function (): void {
    $this->app->detectEnvironment(fn (): string => 'production');

    $panel = Panel::make()->id('panel-guard-production');
    $panel->pages([PanelGuardExcludedPage::class]);

    new PanelGuard($panel)->enforce();
})->throws(UndeclaredComponent::class, PanelGuardExcludedPage::class);

test('it catches an offender registered through the page configuration channel', function (): void {
    $panel = Panel::make()->id('panel-guard-page-configuration');
    $panel->pages([PageConfiguration::make(PanelGuardExcludedPage::class, 'default')]);

    new PanelGuard($panel)->enforce();
})->throws(UndeclaredComponent::class, PanelGuardExcludedPage::class);

test('it catches an offender registered through a WidgetConfiguration', function (): void {
    $panel = Panel::make()->id('panel-guard-widget-configuration');
    $panel->widgets([new WidgetConfiguration(PanelGuardWidget::class)]);

    new PanelGuard($panel)->enforce();
})->throws(UndeclaredComponent::class, PanelGuardWidget::class);

test('it lists every offender in the exception message, not just the first', function (): void {
    $panel = Panel::make()->id('panel-guard-multiple-offenders');
    $panel->pages([PanelGuardExcludedPage::class]);
    $panel->widgets([PanelGuardWidget::class]);

    new PanelGuard($panel)->enforce();
})->throws(UndeclaredComponent::class, sprintf('[%s], [%s]', PanelGuardExcludedPage::class, PanelGuardWidget::class));
