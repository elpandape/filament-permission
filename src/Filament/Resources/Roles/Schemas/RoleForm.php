<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament\Resources\Roles\Schemas;

use ElPandaPe\FilamentPermission\Authorization\GrantablePermissions;
use ElPandaPe\FilamentPermission\Authorization\ReservedRoleName;
use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\AbilityScope;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Catalog\EntityOrigin;
use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use ElPandaPe\FilamentPermission\Catalog\PermissionKey;
use ElPandaPe\FilamentPermission\Catalog\PermissionLabel;
use ElPandaPe\FilamentPermission\Catalog\PermissionMatrixLayout;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Size;
use Filament\Support\Enums\VerticalAlignment;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

final class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        $catalog = PermissionCatalog::discovered();
        $grantable = GrantablePermissions::from($catalog);

        return $schema->components([
            Section::make(trans('filament-permissions::roles.sections.role'))
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label(trans('filament-permissions::roles.fields.name'))
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->rule(new ReservedRoleName),
                ]),
            Section::make(trans('filament-permissions::roles.sections.permissions'))
                ->description(trans('filament-permissions::roles.sections.permissions_description'))
                ->extraAlpineAttributes(['x-data' => "{ query: '' }"])
                ->columnSpanFull()
                ->schema(self::matrix($catalog, $grantable)),
        ]);
    }

    /** @return array<string, string> */
    public static function grantable(): array
    {
        return GrantablePermissions::from(PermissionCatalog::discovered());
    }

    /**
     * Filament keeps state for components it does not render, so only entities the matrix
     * draws get a key.
     *
     * @param  array<int, string>  $held
     * @return array<string, array<int, string>>
     */
    public static function stateFor(array $held, ?PermissionCatalog $catalog = null): array
    {
        $catalog ??= PermissionCatalog::discovered();

        $grantable = GrantablePermissions::from($catalog);

        $state = [];

        foreach ($catalog->entities() as $entity) {
            $options = self::optionsFor($catalog, $entity, $grantable);

            if ($options === []) {
                continue;
            }

            $state[$entity->key] = array_values(array_intersect($held, array_keys($options)));
        }

        return $state;
    }

    /**
     * @param  array<string, string>  $grantable
     * @return array<int, Component>
     */
    private static function matrix(PermissionCatalog $catalog, array $grantable): array
    {
        $declared = count($catalog->names());

        if ($grantable === []) {
            return [
                Callout::make(trans('filament-permissions::roles.callouts.no_grantable_title'))
                    ->warning()
                    ->description(trans('filament-permissions::roles.callouts.no_grantable_description', [
                        'permissions' => self::permissions($declared),
                    ])),
            ];
        }

        $components = [];

        $shown = count($grantable);

        if ($shown < $declared) {
            $components[] = Callout::make(trans('filament-permissions::roles.callouts.partial_title'))
                ->info()
                ->description(self::shortfall($shown, $declared));
        }

        $components[] = Flex::make(self::toolbar($catalog, $grantable))
            ->verticalAlignment(VerticalAlignment::Center)
            ->extraAttributes(['class' => 'fp-toolbar']);

        $components[] = Tabs::make(trans('filament-permissions::roles.tabs.origin_aria_label'))
            ->tabs(self::tabs($catalog, $grantable));

        $components[] = Text::make(PermissionMatrixRender::legend(self::grantableAbilities($catalog, $grantable)));

        return $components;
    }

    /**
     * @param  array<string, string>  $grantable
     * @return array<int, Ability>
     */
    private static function grantableAbilities(PermissionCatalog $catalog, array $grantable): array
    {
        $abilities = [];

        foreach ($catalog->entities() as $entity) {
            $abilities = [...$abilities, ...self::abilitiesFor($catalog, $entity, $grantable)];
        }

        return $abilities;
    }

    private static function shortfall(int $shown, int $declared): string
    {
        $missing = $declared - $shown;

        $head = trans_choice('filament-permissions::roles.shortfall.shown', $shown, ['count' => $shown]);
        $tail = trans_choice('filament-permissions::roles.shortfall.missing', $missing, ['count' => $missing]);

        return trans('filament-permissions::roles.shortfall.body', [
            'head' => $head,
            'declared' => $declared,
            'tail' => $tail,
        ]);
    }

    private static function permissions(int $count): string
    {
        return trans_choice('filament-permissions::roles.permissions_count', $count, ['count' => $count]);
    }

    /**
     * Filament derives a tab's key from its label unless `key()` is set, so two origins
     * worded the same collide into one tab.
     *
     * @param  array<string, string>  $grantable
     * @return array<int, Tab>
     */
    private static function tabs(PermissionCatalog $catalog, array $grantable): array
    {
        $tabs = [];

        foreach (EntityOrigin::cases() as $origin) {
            $cards = [];
            $entities = [];
            $offered = 0;

            $offerable = [];

            foreach ($catalog->entitiesFrom($origin) as $entity) {
                $abilities = self::abilitiesFor($catalog, $entity, $grantable);

                if ($abilities === []) {
                    continue;
                }

                $offered += count($abilities);
                $entities[] = $entity;
                $offerable[$entity->key] = ['entity' => $entity, 'abilities' => $abilities];
            }

            if ($offerable === []) {
                continue;
            }

            $split = PermissionMatrixLayout::partition(
                array_map(fn (array $entry): Entity => $entry['entity'], array_values($offerable)),
                fn (Entity $entity): int => count($catalog->abilitiesFor($entity->key)),
            );

            $multi = array_map(
                fn (Entity $entity): array => [
                    'entity' => $entity,
                    'abilities' => $offerable[$entity->key]['abilities'],
                ],
                $split['multi'],
            );

            if ($multi !== [] && PermissionMatrixLayout::drawsGrid($origin)) {
                $cards[] = self::gridCard($origin, $multi);
            } else {
                foreach ($multi as $row) {
                    $cards[] = self::card($row['entity'], $row['abilities'], self::optionsFrom($row['entity'], $row['abilities']));
                }
            }

            if ($split['single'] !== []) {
                $cards[] = self::gatheredCard(
                    $origin,
                    array_map(
                        fn (Entity $entity): array => [
                            'entity' => $entity,
                            'ability' => $offerable[$entity->key]['abilities'][0],
                        ],
                        $split['single'],
                    ),
                );
            }

            PermissionMatrixCollapse::collapseByDefault($cards);

            $tabs[] = Tab::make(PermissionLabel::origin($origin))
                ->key($origin->value)
                ->badge($offered)
                ->badgeTooltip(trans('filament-permissions::roles.tooltips.grantable_in_group'))
                ->extraAttributes(PermissionMatrixLayout::tabMatchAttributes($origin->value, $entities))
                ->columns(2)
                ->schema($cards);
        }

        return $tabs;
    }

    /**
     * `bulkToggleable()` takes its labels from `filament-forms::components.checkbox_list`,
     * so both are overridden here.
     *
     * @param  array<int, Ability>  $abilities
     * @param  array<string, string>  $options
     */
    private static function card(Entity $entity, array $abilities, array $options): Section
    {
        $total = count($options);

        return Section::make($entity->label)
            ->id(PermissionMatrixLayout::cardId($entity))
            ->collapsible()
            ->description($entity->key)
            ->afterHeader([self::bar($entity, $abilities), self::badge($entity, $options, $total)])
            ->extraAlpineAttributes(PermissionMatrixLayout::searchAttributes($entity))
            ->compact()
            ->schema([
                CheckboxList::make('permissions.'.$entity->key)
                    ->label(trans('filament-permissions::roles.fields.permissions_over', ['entity' => $entity->label]))
                    ->hiddenLabel()
                    ->options($options)
                    ->bulkToggleable()
                    ->selectAllAction(fn (Action $action): Action => $action->label(trans('filament-permissions::roles.actions.select_all'))->color('gray')->size(Size::Small))
                    ->deselectAllAction(fn (Action $action): Action => $action->label(trans('filament-permissions::roles.actions.deselect_all'))->color('gray')->size(Size::Small))
                    ->view('filament-permissions::permission-list')
                    ->viewData(['bands' => PermissionMatrixRender::optionBands($entity, $abilities)]),
            ]);
    }

    /** @param  array<int, array{entity: Entity, abilities: array<int, Ability>}>  $rows */
    private static function gridCard(EntityOrigin $origin, array $rows): Section
    {
        $declared = [];
        $offered = 0;

        foreach ($rows as $row) {
            $declared = [...$declared, ...$row['abilities']];
            $offered += count($row['abilities']);
        }

        $columns = PermissionMatrixLayout::columns($declared);
        $total = count($rows);

        return Section::make(PermissionLabel::origin($origin))
            ->id(PermissionMatrixLayout::gridCardId($origin))
            ->collapsible()
            ->description(trans_choice('filament-permissions::roles.sections.entities', $total, ['count' => $total]))
            ->afterHeader([self::gridBadge($rows, $offered)])
            ->extraAlpineAttributes(PermissionMatrixLayout::groupSearchAttributes(array_column($rows, 'entity')))
            ->compact()
            ->columnSpanFull()
            ->columns(1)
            ->gap(false)
            ->schema([
                Text::make(PermissionMatrixRender::gridHead($columns)),
                ...array_map(
                    fn (array $row): CheckboxList => self::gridRow($row, $columns),
                    $rows,
                ),
            ]);
    }

    /**
     * @param  array{entity: Entity, abilities: array<int, Ability>}  $row
     * @param  array<int, Ability>  $columns
     */
    private static function gridRow(array $row, array $columns): CheckboxList
    {
        $entity = $row['entity'];
        $options = self::optionsFrom($entity, $row['abilities']);

        return CheckboxList::make('permissions.'.$entity->key)
            ->label(trans('filament-permissions::roles.fields.permissions_over', ['entity' => $entity->label]))
            ->hiddenLabel()
            ->options($options)
            ->bulkToggleable()
            ->selectAllAction(fn (Action $action): Action => $action->label(trans('filament-permissions::roles.actions.select_row'))->icon(Heroicon::OutlinedCheckCircle)->iconButton()->color('gray')->size(Size::Small))
            ->deselectAllAction(fn (Action $action): Action => $action->label(trans('filament-permissions::roles.actions.deselect_row'))->icon(Heroicon::OutlinedMinusCircle)->iconButton()->color('gray')->size(Size::Small))
            ->visibleJs(PermissionMatrixLayout::searchJs($entity))
            ->view('filament-permissions::permission-grid-row')
            ->viewData([
                'entity' => $entity->label,
                'entityKey' => $entity->key,
                'values' => array_keys($options),
                'groups' => PermissionMatrixRender::optionCells($entity, $columns, $row['abilities']),
                'unoffered' => trans('filament-permissions::roles.grid.unoffered'),
                'toggle' => trans('filament-permissions::roles.grid.toggle', ['entity' => $entity->label]),
            ]);
    }

    /**
     * @param  array<int, array{entity: Entity, abilities: array<int, Ability>}>  $rows
     */
    private static function gridBadge(array $rows, int $total): Text
    {
        $cache = null;

        $grantedCount = function (Get $get) use ($rows, &$cache): int {
            return $cache ??= self::gridGrantedCount($get, $rows);
        };

        return Text::make(fn (Get $get): string => $grantedCount($get).'/'.$total)
            ->badge()
            ->color(fn (Get $get): string => PermissionMatrixLayout::badgeColor($grantedCount($get), $total));
    }

    /** @param  array<int, array{entity: Entity, abilities: array<int, Ability>}>  $rows */
    private static function gridGrantedCount(Get $get, array $rows): int
    {
        $granted = 0;

        foreach ($rows as $row) {
            $granted += self::grantedCount($get, $row['entity'], self::optionsFrom($row['entity'], $row['abilities']));
        }

        return $granted;
    }

    /** @param  array<int, array{entity: Entity, ability: Ability}>  $components */
    private static function gatheredCard(EntityOrigin $origin, array $components): Section
    {
        $mixed = PermissionMatrixRender::mixedAbilities($components);
        $entities = array_column($components, 'entity');
        $total = count($components);

        return Section::make(PermissionLabel::origin($origin))
            ->id(PermissionMatrixLayout::groupCardId($origin))
            ->collapsible()
            ->description(trans_choice('filament-permissions::roles.sections.components', $total, ['count' => $total]))
            ->afterHeader([self::groupBadge($components, $total)])
            ->extraAlpineAttributes(PermissionMatrixLayout::groupSearchAttributes($entities))
            ->compact()
            ->columnSpanFull()
            ->columns(3)
            ->schema([
                Text::make($mixed
                    ? trans('filament-permissions::roles.sections.grants_many')
                    : trans('filament-permissions::roles.sections.grants_one', [
                        'ability' => mb_strtolower(PermissionLabel::ability($components[0]['ability']->name)),
                    ]))->columnSpanFull(),
                ...array_map(
                    fn (array $component): CheckboxList => self::singleRow($component, $mixed),
                    $components,
                ),
            ]);
    }

    /** @param  array{entity: Entity, ability: Ability}  $component */
    private static function singleRow(array $component, bool $mixed): CheckboxList
    {
        $entity = $component['entity'];
        $ability = $component['ability'];
        $name = PermissionKey::for($entity, $ability);

        return CheckboxList::make('permissions.'.$entity->key)
            ->label($entity->label)
            ->hiddenLabel()
            ->options([$name => PermissionLabel::ability($ability->name)])
            ->view('filament-permissions::permission-single-row')
            ->viewData([
                'value' => $name,
                'key' => $entity->key,
                'entity' => $entity->label,
                'ability' => $mixed ? PermissionLabel::ability($ability->name) : null,
                'scope' => AbilityScope::for($ability->name)->value,
            ]);
    }

    /** @param  array<int, array{entity: Entity, ability: Ability}>  $components */
    private static function groupBadge(array $components, int $total): Text
    {
        $cache = null;

        $grantedCount = function (Get $get) use ($components, &$cache): int {
            return $cache ??= count(array_filter(
                $components,
                static fn (array $component): bool => $get->array('permissions.'.$component['entity']->key) !== [],
            ));
        };

        return Text::make(fn (Get $get): string => $grantedCount($get).'/'.$total)
            ->badge()
            ->color(fn (Get $get): string => PermissionMatrixLayout::badgeColor($grantedCount($get), $total));
    }

    /** @param  array<int, Ability>  $abilities */
    private static function bar(Entity $entity, array $abilities): Text
    {
        return Text::make(function (Get $get) use ($entity, $abilities): Htmlable {
            /** @var array<int, string> $held */
            $held = $get->array('permissions.'.$entity->key);

            return PermissionMatrixRender::grantBar($entity, $abilities, $held);
        });
    }

    /**
     * Filament evaluates `content()` and `color()` as two separate closures; `$cache` keeps
     * the count from being computed twice.
     *
     * @param  array<string, string>  $options
     */
    private static function badge(Entity $entity, array $options, int $total): Text
    {
        $cache = null;

        $grantedCount = function (Get $get) use ($entity, $options, &$cache): int {
            return $cache ??= self::grantedCount($get, $entity, $options);
        };

        return Text::make(fn (Get $get): string => $grantedCount($get).'/'.$total)
            ->badge()
            ->color(fn (Get $get): string => PermissionMatrixLayout::badgeColor($grantedCount($get), $total));
    }

    /** @param  array<string, string>  $options */
    private static function grantedCount(Get $get, Entity $entity, array $options): int
    {
        /** @var array<int, string> $held */
        $held = $get->array('permissions.'.$entity->key);

        return count(array_intersect($held, array_keys($options)));
    }

    /**
     * @param  array<string, string>  $grantable
     * @return array<int, Ability>
     */
    private static function abilitiesFor(PermissionCatalog $catalog, Entity $entity, array $grantable): array
    {
        return array_values(array_filter(
            $catalog->abilitiesFor($entity->key),
            fn (Ability $ability): bool => isset($grantable[PermissionKey::for($entity, $ability)]),
        ));
    }

    /**
     * @param  array<int, Ability>  $abilities
     * @return array<string, string>
     */
    private static function optionsFrom(Entity $entity, array $abilities): array
    {
        $options = [];

        foreach ($abilities as $ability) {
            $options[PermissionKey::for($entity, $ability)] = PermissionLabel::ability($ability->name);
        }

        return $options;
    }

    /**
     * @param  array<string, string>  $grantable
     * @return array<string, string>
     */
    private static function optionsFor(PermissionCatalog $catalog, Entity $entity, array $grantable): array
    {
        return self::optionsFrom($entity, self::abilitiesFor($catalog, $entity, $grantable));
    }

    /**
     * @param  array<string, string>  $grantable
     * @return array<int, Action|Text>
     */
    private static function toolbar(PermissionCatalog $catalog, array $grantable): array
    {
        return [
            PermissionMatrixSearch::field(),
            ...PermissionMatrixCollapse::collapseAllAction(self::cardIds($catalog, $grantable)),
            ...self::bulkActions($catalog, $grantable),
        ];
    }

    /**
     * @param  array<string, string>  $grantable
     * @return array<int, string>
     */
    private static function cardIds(PermissionCatalog $catalog, array $grantable): array
    {
        $ids = [];
        $grids = [];
        $groups = [];

        foreach ($catalog->entities() as $entity) {
            $abilities = self::abilitiesFor($catalog, $entity, $grantable);

            if ($abilities === []) {
                continue;
            }

            if (count($catalog->abilitiesFor($entity->key)) === 1) {
                $groups[$entity->origin->value] = PermissionMatrixLayout::groupCardId($entity->origin);

                continue;
            }

            if (PermissionMatrixLayout::drawsGrid($entity->origin)) {
                $grids[$entity->origin->value] = PermissionMatrixLayout::gridCardId($entity->origin);

                continue;
            }

            $ids[] = PermissionMatrixLayout::cardId($entity);
        }

        return [...$ids, ...array_values($grids), ...array_values($groups)];
    }

    /**
     * @param  array<string, string>  $grantable
     * @return array<int, Action>
     */
    private static function bulkActions(PermissionCatalog $catalog, array $grantable): array
    {
        return [
            Action::make('grantAll')
                ->label(trans('filament-permissions::roles.actions.grant_all'))
                ->button()
                ->outlined()
                ->color('gray')
                ->size(Size::Small)
                ->action(fn (Set $set): mixed => $set('permissions', self::stateFor(array_keys($grantable), $catalog))),
            Action::make('revokeAll')
                ->label(trans('filament-permissions::roles.actions.revoke_all'))
                ->link()
                ->color('danger')
                ->size(Size::Small)
                ->action(fn (Set $set): mixed => $set('permissions', self::stateFor([], $catalog))),
        ];
    }
}
