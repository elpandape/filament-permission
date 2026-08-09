<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament;

use ElPandaPe\FilamentPermission\Contracts\DefinesPermissions;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Widgets\WidgetConfiguration;
use Illuminate\Support\Facades\Config;

final readonly class PanelGuard
{
    public function __construct(private Panel $panel) {}

    public function enforce(): void
    {
        $excluded = Config::array('filament-permissions.discovery.exclude');

        $offenders = [
            ...$this->offendingPages($excluded),
            ...$this->offendingWidgets($excluded),
        ];

        if ($offenders === []) {
            return;
        }

        throw UndeclaredComponent::for($offenders);
    }

    /**
     * @param  array<int|string, mixed>  $excluded
     * @return array<int, class-string>
     */
    private function offendingPages(array $excluded): array
    {
        return array_values(array_filter(
            $this->pages(),
            fn (string $page): bool => ! $this->declares($page, $excluded),
        ));
    }

    /**
     * @param  array<int|string, mixed>  $excluded
     * @return array<int, class-string>
     */
    private function offendingWidgets(array $excluded): array
    {
        $offenders = [];

        foreach ($this->panel->getWidgets() as $widget) {
            $class = $widget instanceof WidgetConfiguration ? $widget->widget : $widget;

            if (! $this->declares($class, $excluded)) {
                $offenders[] = $class;
            }
        }

        return $offenders;
    }

    /**
     * Filament registers pages both directly and through `PageConfiguration`; this must read
     * the same channels as `PanelDiscovery::pages()` or a granted page slips past the guard.
     *
     * @return array<int, class-string<Page>>
     */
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

    /**
     * @param  class-string  $component
     * @param  array<int|string, mixed>  $excluded
     */
    private function declares(string $component, array $excluded): bool
    {
        if (in_array($component, $excluded, strict: true)) {
            return true;
        }

        if (is_a($component, DefinesPermissions::class, allow_string: true)) {
            return true;
        }

        $traits = class_uses_recursive($component);

        return in_array(AuthorizesPage::class, $traits, strict: true)
            || in_array(AuthorizesWidget::class, $traits, strict: true);
    }
}
