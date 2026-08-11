<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament\Resources\Roles\Schemas;

use ElPandaPe\FilamentPermission\Authorization\CurrentUser;
use ElPandaPe\FilamentPermission\Authorization\PrivilegedRole;
use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Catalog\EntityOrigin;
use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use ElPandaPe\FilamentPermission\Catalog\PermissionKey;
use ElPandaPe\FilamentPermission\Catalog\PermissionLabel;
use ElPandaPe\FilamentPermission\Catalog\PermissionMatrixLayout;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Enums\VerticalAlignment;
use Illuminate\Support\HtmlString;
use Spatie\Permission\Models\Role;

final class RoleInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $catalog = PermissionCatalog::discovered();

        return $schema->columns(1)->components([
            Callout::make(trans('filament-permissions::roles.callouts.privileged_role_title'))
                ->info()
                ->visible(fn (Role $record): bool => PrivilegedRole::is($record->name))
                ->description(trans('filament-permissions::roles.callouts.privileged_role_description')),
            Callout::make(trans('filament-permissions::roles.callouts.own_role_title'))
                ->info()
                ->visible(fn (Role $record): bool => ! PrivilegedRole::is($record->name)
                    && CurrentUser::holdsRole($record->name))
                ->description(trans('filament-permissions::roles.callouts.own_role_description')),
            Section::make()->schema(fn (Role $record): array => [self::summary($record, $catalog)]),
            Section::make(trans('filament-permissions::roles.sections.permissions'))
                ->description(trans('filament-permissions::roles.sections.permissions_description_readonly'))
                ->extraAlpineAttributes(['x-data' => "{ query: '' }"])
                ->columnSpanFull()
                ->schema(fn (Role $record): array => self::granted($record, $catalog)),
        ]);
    }

    /** @return array<int, Action|Text> */
    private static function toolbar(PermissionCatalog $catalog): array
    {
        $ids = [];
        $grids = [];
        $groups = [];

        foreach ($catalog->entities() as $entity) {
            if (count($catalog->abilitiesFor($entity->key)) === 1) {
                $groups[$entity->origin->value] = PermissionMatrixLayout::groupCardId($entity->origin);

                continue;
            }

            if (PermissionMatrixLayout::drawsGrid($entity->origin)) {
                $grids[$entity->key] = PermissionMatrixLayout::rowId($entity);

                continue;
            }

            $ids[] = PermissionMatrixLayout::cardId($entity);
        }

        $ids = [...$ids, ...array_values($grids), ...array_values($groups)];

        return [
            PermissionMatrixSearch::field(),
            ...PermissionMatrixCollapse::collapseAllAction($ids),
        ];
    }

    /**
     * What the two folding buttons have to work on: cards, rows, or nothing.
     *
     * A card folds at any width. A grid row folds only where it is drawn as one, which is a
     * narrow screen — so on a wide one a screen with nothing but a grid has two buttons that
     * move nothing, and the stylesheet takes them away by reading this.
     */
    private static function foldable(PermissionCatalog $catalog): string
    {
        $cards = false;
        $rows = false;

        foreach ($catalog->entities() as $entity) {
            if (count($catalog->abilitiesFor($entity->key)) === 1) {
                $cards = true;

                continue;
            }

            PermissionMatrixLayout::drawsGrid($entity->origin)
                ? $rows = true
                : $cards = true;
        }

        return match (true) {
            $cards => 'cards',
            $rows => 'rows',
            default => 'none',
        };
    }

    /** @return array<int, Component> */
    private static function granted(Role $record, PermissionCatalog $catalog): array
    {
        /** @var array<int, string> $held */
        $held = $record->permissions->pluck('name')->all();

        $components = [];

        $tabs = self::tabs($catalog, $held);

        if ($tabs !== []) {
            $components[] = Flex::make(self::toolbar($catalog))
                ->verticalAlignment(VerticalAlignment::Center)
                ->extraAttributes(['class' => 'fp-toolbar', 'data-fold' => self::foldable($catalog)]);
            $components[] = Tabs::make(trans('filament-permissions::roles.tabs.origin_aria_label'))->tabs($tabs);
            $components[] = Text::make(PermissionMatrixRender::legend(self::declaredAbilities($catalog)));
        }

        $orphans = array_values(array_diff($held, $catalog->names()));

        if ($orphans !== []) {
            $components[] = Section::make(trans('filament-permissions::roles.sections.orphaned'))
                ->description(trans('filament-permissions::roles.sections.orphaned_description'))
                ->compact()
                ->schema([
                    TextEntry::make('orphans')
                        ->label(trans('filament-permissions::roles.fields.orphaned_permissions'))
                        ->hiddenLabel()
                        ->badge()
                        ->color('gray')
                        ->state($orphans),
                ]);
        }

        return $components;
    }

    /**
     * @param  array<int, string>  $held
     * @return array<int, Tab>
     */
    private static function tabs(PermissionCatalog $catalog, array $held): array
    {
        $tabs = [];

        foreach (EntityOrigin::cases() as $origin) {
            // `$cards` is what folds and what `collapseByDefault()` counts; `$content` is
            // what the tab draws. The grid is in the second only: it has no card of its own
            // any more, and its rows fold one by one on a narrow screen.
            $cards = [];
            $content = [];
            $entities = [];
            $granted = 0;
            $declared = 0;

            $declaredFor = [];

            foreach ($catalog->entitiesFrom($origin) as $entity) {
                $abilities = $catalog->abilitiesFor($entity->key);

                $declared += count($abilities);
                $granted += self::grantedCount($entity, $abilities, $held);

                $entities[] = $entity;
                $declaredFor[$entity->key] = $abilities;
            }

            if ($entities === []) {
                continue;
            }

            $split = PermissionMatrixLayout::partition(
                $entities,
                fn (Entity $entity): int => count($declaredFor[$entity->key]),
            );

            $multi = array_map(
                fn (Entity $entity): array => ['entity' => $entity, 'abilities' => $declaredFor[$entity->key]],
                $split['multi'],
            );

            if ($multi !== [] && PermissionMatrixLayout::drawsGrid($origin)) {
                $content[] = self::grid($multi, $held);
            } else {
                foreach ($multi as $row) {
                    $card = self::card($row['entity'], $row['abilities'], $held, self::grantedCount($row['entity'], $row['abilities'], $held));
                    $cards[] = $card;
                    $content[] = $card;
                }
            }

            if ($split['single'] !== []) {
                $gathered = self::gatheredCard(
                    $origin,
                    array_map(
                        fn (Entity $entity): array => [
                            'entity' => $entity,
                            'ability' => $declaredFor[$entity->key][0],
                        ],
                        $split['single'],
                    ),
                    $held,
                );

                $cards[] = $gathered;
                $content[] = $gathered;
            }

            PermissionMatrixCollapse::collapseByDefault($cards);

            $tabs[] = Tab::make(PermissionLabel::origin($origin))
                ->key($origin->value)
                ->badge($granted.'/'.$declared)
                ->badgeTooltip(trans('filament-permissions::roles.tooltips.granted_of_declared'))
                ->extraAttributes(PermissionMatrixLayout::tabMatchAttributes($origin->value, $entities))
                ->columns(2)
                ->schema($content);
        }

        return $tabs;
    }

    /**
     * @param  array<int, array{entity: Entity, abilities: array<int, Ability>}>  $rows
     * @param  array<int, string>  $held
     */
    private static function grid(array $rows, array $held): Text
    {
        // Plain, like the editing side: a card headed «Resources» inside a tab headed
        // «Resources» said it twice, and folding it did what the toolbar already does. The
        // view hides itself when a search matches nothing in the group, which is the only
        // thing the card was still carrying.
        $show = PermissionMatrixLayout::groupSearchJs(array_column($rows, 'entity'));

        return Text::make(PermissionMatrixRender::entryGrid($rows, $held, $show))->columnSpanFull();
    }

    /**
     * @param  array<int, array{entity: Entity, ability: Ability}>  $components
     * @param  array<int, string>  $held
     */
    private static function gatheredCard(EntityOrigin $origin, array $components, array $held): Section
    {
        $mixed = PermissionMatrixRender::mixedAbilities($components);
        $entities = array_column($components, 'entity');
        $total = count($components);

        $granted = count(array_filter(
            $components,
            fn (array $component): bool => in_array(
                PermissionKey::for($component['entity'], $component['ability']),
                $held,
                strict: true,
            ),
        ));

        return Section::make(PermissionLabel::origin($origin))
            ->id(PermissionMatrixLayout::groupCardId($origin))
            ->collapsible()
            ->description(trans_choice('filament-permissions::roles.sections.components', $total, ['count' => $total]))
            ->afterHeader([
                Text::make($granted.'/'.$total)
                    ->badge()
                    ->color(PermissionMatrixLayout::badgeColor($granted, $total)),
            ])
            ->extraAlpineAttributes(PermissionMatrixLayout::groupSearchAttributes($entities))
            ->compact()
            ->columnSpanFull()
            ->schema([
                Text::make($mixed
                    ? trans('filament-permissions::roles.sections.grants_many')
                    : trans('filament-permissions::roles.sections.grants_one', [
                        'ability' => mb_strtolower(PermissionLabel::ability($components[0]['ability']->name)),
                    ])),
                Text::make(PermissionMatrixRender::singleEntries($components, $held, $mixed)),
            ]);
    }

    /** @return array<int, Ability> */
    private static function declaredAbilities(PermissionCatalog $catalog): array
    {
        $abilities = [];

        foreach ($catalog->entities() as $entity) {
            $abilities = [...$abilities, ...$catalog->abilitiesFor($entity->key)];
        }

        return $abilities;
    }

    /**
     * @param  array<int, Ability>  $abilities
     * @param  array<int, string>  $held
     */
    private static function grantedCount(Entity $entity, array $abilities, array $held): int
    {
        return count(array_filter(
            $abilities,
            fn (Ability $ability): bool => in_array(PermissionKey::for($entity, $ability), $held, strict: true),
        ));
    }

    /**
     * @param  array<int, Ability>  $abilities
     * @param  array<int, string>  $held
     */
    private static function card(Entity $entity, array $abilities, array $held, int $granted): Section
    {
        $total = count($abilities);

        return Section::make($entity->label)
            ->id(PermissionMatrixLayout::cardId($entity))
            ->collapsible()
            ->description($entity->key)
            ->afterHeader([
                Text::make(PermissionMatrixRender::grantBar($entity, $abilities, $held)),
                Text::make($granted.'/'.$total)
                    ->badge()
                    ->color(PermissionMatrixLayout::badgeColor($granted, $total)),
            ])
            ->extraAlpineAttributes(PermissionMatrixLayout::searchAttributes($entity))
            ->compact()
            ->schema([
                Text::make(new HtmlString(view('filament-permissions::permission-entries', [
                    'bands' => PermissionMatrixRender::entryBands($entity, $abilities, $held),
                ])->render())),
            ]);
    }

    private static function summary(Role $record, PermissionCatalog $catalog): Text
    {
        /** @var array<int, string> $held */
        $held = $record->permissions->pluck('name')->all();

        $declared = count($catalog->names());

        return Text::make(new HtmlString(view('filament-permissions::role-summary', [
            'composition' => PermissionMatrixRender::composition($catalog, $held),
            'name' => $record->name,
            'guard' => trans('filament-permissions::roles.summary.guard', ['name' => $record->guard_name]),
            'created' => trans('filament-permissions::roles.summary.created_relative', [
                'when' => $record->created_at?->diffForHumans() ?? '—',
            ]),
            'createdExact' => $record->created_at?->toDayDateTimeString() ?? '',
            'granted' => count(array_intersect($held, $catalog->names())),
            'declared' => $declared,
            'of' => trans('filament-permissions::roles.summary.of'),
            'caption' => trans('filament-permissions::roles.summary.granted_caption'),
        ])->render()));
    }
}
