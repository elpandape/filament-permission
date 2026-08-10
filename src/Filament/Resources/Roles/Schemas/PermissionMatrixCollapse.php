<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament\Resources\Roles\Schemas;

use ElPandaPe\FilamentPermission\Catalog\PermissionMatrixLayout;
use Filament\Actions\Action;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;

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
                // The icon is what a narrow screen keeps when it drops the label. These
                // two only fold and unfold what is already on screen, so an icon on its
                // own says enough; the two that change permissions keep their words.
                ->icon(Heroicon::OutlinedChevronUp)
                // Named explicitly because a narrow screen collapses the label to nothing
                // and Filament writes it as a bare text node, not an element that could be
                // hidden the way hidden text usually is. Without this the button would
                // shrink to an icon with no name at all.
                ->extraAttributes(['aria-label' => trans('filament-permissions::roles.actions.collapse_all')])
                ->button()
                ->outlined()
                ->color('gray')
                ->size(Size::Small)
                ->actionJs(PermissionMatrixLayout::dispatchAllJs('collapse-section', $ids)),
            Action::make('expandAllCards')
                ->label(trans('filament-permissions::roles.actions.expand_all'))
                ->icon(Heroicon::OutlinedChevronDown)
                ->extraAttributes(['aria-label' => trans('filament-permissions::roles.actions.expand_all')])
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
