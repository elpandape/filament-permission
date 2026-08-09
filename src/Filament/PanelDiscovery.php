<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament;

use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\ComponentPermission;
use ElPandaPe\FilamentPermission\Catalog\CustomPermissions;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Catalog\EntityOrigin;
use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use ElPandaPe\FilamentPermission\Contracts\DefinesPermissions;
use ElPandaPe\FilamentPermission\Contracts\DiscoversPermissions;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Widgets\Widget;
use Filament\Widgets\WidgetConfiguration;
use Illuminate\Support\Facades\Config;

final readonly class PanelDiscovery implements DiscoversPermissions
{
    public function __construct(private Panel $panel) {}

    public function discover(PermissionCatalog $catalog): void
    {
        $excluded = Config::array('filament-permissions.discovery.exclude');

        foreach ($this->resources() as $resource) {
            $this->register($catalog, $resource, $excluded, EntityOrigin::Resource, $this->resourceEntity($resource), $this->resourceAbilities());
        }

        foreach ($this->pages() as $page) {
            $this->register($catalog, $page, $excluded, EntityOrigin::Page, ComponentPermission::entity($page), ComponentPermission::abilities($page));
        }

        foreach ($this->widgets() as $widget) {
            $this->register($catalog, $widget, $excluded, EntityOrigin::Widget, ComponentPermission::entity($widget), ComponentPermission::abilities($widget));
        }

        // Must run last: a custom key naming an existing entity merges into it.
        CustomPermissions::discover($catalog);
    }

    /**
     * @param  class-string  $class
     * @param  array<int|string, mixed>  $excluded
     * @param  array<int, Ability>  $abilities
     */
    private function register(PermissionCatalog $catalog, string $class, array $excluded, EntityOrigin $origin, Entity $entity, array $abilities): void
    {
        if (in_array($class, $excluded, strict: true)) {
            return;
        }

        if (is_a($class, DefinesPermissions::class, allow_string: true)) {
            $catalog->add($class::permissionEntity()->from($origin), ...$class::permissionAbilities());

            return;
        }

        $catalog->add($entity->from($origin), ...$abilities);
    }

    /** @return array<int, class-string<\Filament\Resources\Resource>> */
    private function resources(): array
    {
        $classes = array_values($this->panel->getResources());

        foreach ($this->panel->getResourceConfigurations() as $configuration) {
            $classes[] = $configuration->getResource();
        }

        return array_values(array_filter(
            $classes,
            fn (string $class): bool => is_a($class, Resource::class, allow_string: true),
        ));
    }

    /** @return array<int, class-string<Page>> */
    private function pages(): array
    {
        $classes = array_values($this->panel->getPages());

        foreach ($this->panel->getPageConfigurations() as $configuration) {
            $classes[] = $configuration->getPage();
        }

        return array_values(array_filter(
            $classes,
            fn (string $class): bool => is_a($class, Page::class, allow_string: true),
        ));
    }

    /** @return array<int, class-string<Widget>> */
    private function widgets(): array
    {
        return array_values(array_map(
            fn (string|WidgetConfiguration $widget): string => $widget instanceof WidgetConfiguration
                ? $widget->widget
                : $widget,
            $this->panel->getWidgets(),
        ));
    }

    /** @param  class-string<\Filament\Resources\Resource>  $resource */
    private function resourceEntity(string $resource): Entity
    {
        return new Entity($resource::getSlug($this->panel), $resource::getBreadcrumb());
    }

    /** @return array<int, Ability> */
    private function resourceAbilities(): array
    {
        /** @var array<int, string> $methods */
        $methods = Config::array('filament-permissions.policies.methods');

        return array_map(
            fn (string $method): Ability => new Ability($method),
            $methods,
        );
    }
}
