<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament\Resources\Roles\Schemas;

use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

/**
 * `x-model="query"` resolves against the `x-data` declared on the permissions section in
 * `RoleForm` and `RoleInfolist`.
 *
 * Filament's panel CSS ships purged to the classes its own Blade views reference, so plain
 * Tailwind utilities such as `w-full` render unstyled here.
 *
 * The width cap lives in the stylesheet under `.fp-search` and not in a `style` attribute,
 * because a narrow screen has to lift it: the box takes the row there, and an inline style
 * is the one thing a media query cannot outrank.
 */
final class PermissionMatrixSearch
{
    /**
     * A `Flex` marks its first child `fi-growable` by default, so without `grow(false)` this
     * box stretches and pushes the rest of the toolbar to the far right.
     */
    public static function field(): Text
    {
        return Text::make(new HtmlString(Blade::render(<<<'BLADE'
            <label for="permission-matrix-search" class="fi-sr-only">{{ $label }}</label>
            <x-filament::input.wrapper :prefix-icon="$icon" class="fp-search">
                <x-filament::input
                    type="search"
                    id="permission-matrix-search"
                    x-model="query"
                    placeholder="{{ $placeholder }}"
                />
            </x-filament::input.wrapper>
            BLADE, [
            'icon' => Heroicon::MagnifyingGlass,
            'label' => trans('filament-permissions::roles.search.label'),
            'placeholder' => trans('filament-permissions::roles.search.placeholder'),
        ])))->grow(false);
    }
}
