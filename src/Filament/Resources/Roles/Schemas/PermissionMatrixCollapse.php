<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament\Resources\Roles\Schemas;

use ElPandaPe\FilamentPermission\Catalog\PermissionMatrixLayout;
use Filament\Actions\Action;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\Size;

final class PermissionMatrixCollapse
{
    /**
     * `actionJs()` runs entirely in the browser and disables the Livewire click handler,
     * so neither action is mountable from the server.
     *
     * @param  array<int, string>  $ids
     * @return array<int, Action>
     */
    public static function collapseAllAction(array $ids): array
    {
        return [
            Action::make('collapseAllCards')
                ->label(trans('filament-permissions::roles.actions.collapse_all'))
                ->button()
                ->outlined()
                ->color('gray')
                ->size(Size::Small)
                ->actionJs(PermissionMatrixLayout::dispatchAllJs('collapse-section', $ids)),
            Action::make('expandAllCards')
                ->label(trans('filament-permissions::roles.actions.expand_all'))
                ->button()
                ->outlined()
                ->color('gray')
                ->size(Size::Small)
                ->actionJs(PermissionMatrixLayout::dispatchAllJs('expand-section', $ids)),
        ];
    }

    /** @param  array<int, Section>  $cards */
    public static function collapseByDefault(array $cards): void
    {
        if (count($cards) <= PermissionMatrixLayout::COLLAPSE_THRESHOLD) {
            return;
        }

        foreach ($cards as $card) {
            $card->collapsed();
        }
    }
}
