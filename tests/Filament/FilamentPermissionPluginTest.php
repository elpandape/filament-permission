<?php

declare(strict_types=1);

use ElPandaPe\FilamentPermission\Filament\FilamentPermissionPlugin;
use ElPandaPe\FilamentPermission\Filament\UndeclaredComponent;
use ElPandaPe\FilamentPermission\Tests\TestCase;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Panel;

pest()->extend(TestCase::class);

test('the plugin is registered in the admin panel', function (): void {
    expect(Filament::getPanel('admin')->getPlugin('filament-permission'))
        ->toBeInstanceOf(FilamentPermissionPlugin::class);
});

test('its identifier is stable', function (): void {
    expect(FilamentPermissionPlugin::make()->getId())->toBe('filament-permission');
});

test('booting the plugin is what puts the guard in front of the panel', function (): void {
    $page = new class extends Page {};

    $panel = Panel::make()->id('filament-permission-plugin-boot')->pages([$page::class]);

    FilamentPermissionPlugin::make()->boot($panel);
})->throws(UndeclaredComponent::class);

test('booting it leaves a panel that declares everything alone', function (): void {
    $panel = Filament::getPanel('admin');

    expect(function () use ($panel): void {
        FilamentPermissionPlugin::make()->boot($panel);
    })->not->toThrow(UndeclaredComponent::class);
});
