<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament\Resources\Roles\Schemas;

use ElPandaPe\FilamentPermission\Catalog\Ability;
use ElPandaPe\FilamentPermission\Catalog\AbilityScope;
use ElPandaPe\FilamentPermission\Catalog\Entity;
use ElPandaPe\FilamentPermission\Catalog\PermissionCatalog;
use ElPandaPe\FilamentPermission\Catalog\PermissionKey;
use ElPandaPe\FilamentPermission\Catalog\PermissionLabel;
use ElPandaPe\FilamentPermission\Catalog\PermissionMatrixLayout;
use Illuminate\Contracts\Support\Htmlable;

final class PermissionMatrixRender
{
    /**
     * @param  array<int, Ability>  $abilities
     * @return array<int, array{scope: string, label: string, options: array<string, string>}>
     */
    public static function optionBands(Entity $entity, array $abilities): array
    {
        $bands = [];

        foreach (PermissionMatrixLayout::bands($abilities) as $scope => $inScope) {
            $options = [];

            foreach ($inScope as $ability) {
                $options[PermissionKey::for($entity, $ability)] = PermissionLabel::ability($ability->name);
            }

            $bands[] = [
                'scope' => $scope,
                'label' => PermissionLabel::scope(AbilityScope::from($scope)),
                'options' => $options,
            ];
        }

        return $bands;
    }

    /**
     * @param  array<int, Ability>  $abilities
     * @param  array<int, string>  $held
     * @return array<int, array{scope: string, label: string, abilities: array<int, array{name: string, label: string, granted: bool, state: string}>}>
     */
    public static function entryBands(Entity $entity, array $abilities, array $held): array
    {
        $bands = [];

        foreach (PermissionMatrixLayout::bands($abilities) as $scope => $inScope) {
            $rows = [];

            foreach ($inScope as $ability) {
                $granted = self::holds($entity, $ability, $held);

                $rows[] = [
                    'name' => PermissionKey::for($entity, $ability),
                    'label' => PermissionLabel::ability($ability->name),
                    'granted' => $granted,
                    'state' => self::state($granted),
                ];
            }

            $bands[] = [
                'scope' => $scope,
                'label' => PermissionLabel::scope(AbilityScope::from($scope)),
                'abilities' => $rows,
            ];
        }

        return $bands;
    }

    /**
     * @param  array<int, Ability>  $columns
     * @return array<int, array{scope: string, label: string, columns: array<int, array{name: string, short: string, full: string, bulk: bool}>}>
     */
    public static function columnGroups(array $columns): array
    {
        $groups = [];

        foreach (PermissionMatrixLayout::bands($columns) as $scope => $inScope) {
            $headers = [];

            foreach ($inScope as $ability) {
                $headers[] = [
                    'name' => $ability->name,
                    'short' => PermissionLabel::abilityShort($ability->name),
                    'full' => PermissionLabel::ability($ability->name),
                    'bulk' => PermissionLabel::abilityIsBulk($ability->name),
                ];
            }

            $groups[] = [
                'scope' => $scope,
                'label' => PermissionLabel::scope(AbilityScope::from($scope)),
                'columns' => $headers,
            ];
        }

        return $groups;
    }

    /**
     * What a role carries, grouped the way the grid is read: one line per entity, its
     * abilities as chips tinted by scope.
     *
     * Only what the role holds. The grid elsewhere draws the whole catalogue and marks
     * what is granted, which is the right shape for deciding; this is the right shape for
     * being told, and a wall of empty boxes would bury the handful that are not.
     *
     * Walked from the catalogue and not from the stored names, so an ability keeps the
     * label and the scope it has everywhere else. What the catalogue does not know about
     * is listed after, under its own heading: a permission nothing declares is the one
     * thing here worth a second look.
     *
     * @param  array<int, string>  $held
     */
    public static function rolePermissions(PermissionCatalog $catalog, array $held): Htmlable
    {
        $groups = [];
        $total = 0;

        foreach ($catalog->entities() as $entity) {
            $chips = [];

            foreach ($catalog->abilitiesFor($entity->key) as $ability) {
                if (! in_array(PermissionKey::for($entity, $ability), $held, strict: true)) {
                    continue;
                }

                $chips[] = [
                    'label' => PermissionLabel::ability($ability->name),
                    'scope' => AbilityScope::for($ability->name)->value,
                ];
            }

            if ($chips === []) {
                continue;
            }

            $total += count($chips);

            $groups[] = [
                'entity' => $entity->label,
                'key' => $entity->key,
                'count' => count($chips),
                'chips' => $chips,
            ];
        }

        $orphans = array_values(array_diff($held, $catalog->names()));

        return view('filament-permissions::role-permissions', [
            'groups' => $groups,
            'orphans' => $orphans,
            'total' => $total + count($orphans),
            'orphanHeading' => trans('filament-permissions::roles.sections.orphaned'),
            'empty' => trans('filament-permissions::roles.relation.no_permissions'),
            'legend' => self::legendScopes(),
        ]);
    }

    /** @param  array<int, Ability>  $columns */
    public static function gridHead(array $columns, ?string $groupShow = null): Htmlable
    {
        return view('filament-permissions::permission-grid-head', [...self::head($columns), 'groupShow' => $groupShow]);
    }

    /**
     * @param  array<int, Ability>  $columns
     * @param  array<int, Ability>  $offered
     * @return array<int, array{scope: string, label: string, cells: array<int, array{value: string|null, short: string, label: string}>}>
     */
    public static function optionCells(Entity $entity, array $columns, array $offered): array
    {
        $names = self::names($offered);

        $groups = [];

        foreach (PermissionMatrixLayout::bands($columns) as $scope => $inScope) {
            $cells = [];

            foreach ($inScope as $ability) {
                $offers = in_array($ability->name, $names, strict: true);

                $cells[] = [
                    'value' => $offers ? PermissionKey::for($entity, $ability) : null,
                    // The name on its own, for the card a narrow screen draws instead of
                    // the grid: the card is already headed by the entity, so repeating it
                    // on all twelve of its lines says nothing the reader does not know.
                    // The full one stays on the element that names it to a screen reader,
                    // where there is no card heading to lean on.
                    'short' => PermissionLabel::ability($ability->name),
                    'label' => trans('filament-permissions::roles.grid.option', [
                        'entity' => $entity->label,
                        'ability' => PermissionLabel::ability($ability->name),
                    ]),
                ];
            }

            $groups[] = ['scope' => $scope, 'label' => PermissionLabel::scope(AbilityScope::from($scope)), 'cells' => $cells];
        }

        return $groups;
    }

    /**
     * @param  array<int, array{entity: Entity, abilities: array<int, Ability>}>  $rows
     * @param  array<int, string>  $held
     */
    public static function entryGrid(array $rows, array $held, ?string $groupShow = null): Htmlable
    {
        $declared = [];

        foreach ($rows as $row) {
            $declared = [...$declared, ...$row['abilities']];
        }

        $columns = PermissionMatrixLayout::columns($declared);

        $entries = [];

        foreach ($rows as $row) {
            $entity = $row['entity'];

            $entries[] = [
                'entity' => $entity->label,
                'key' => $entity->key,
                'granted' => count(array_filter(
                    $row['abilities'],
                    fn (Ability $ability): bool => self::holds($entity, $ability, $held),
                )),
                'total' => count($row['abilities']),
                'show' => PermissionMatrixLayout::searchJs($entity),
                'groups' => self::entryCells($entity, $columns, $row['abilities'], $held),
                'toggle' => trans('filament-permissions::roles.grid.toggle', ['entity' => $entity->label]),
                'rowId' => PermissionMatrixLayout::rowId($entity),
            ];
        }

        return view('filament-permissions::permission-grid', [
            ...self::head($columns),
            'groupShow' => $groupShow,
            'rows' => $entries,
            'undeclared' => trans('filament-permissions::roles.grid.undeclared'),
        ]);
    }

    /**
     * @param  array<int, array{entity: Entity, ability: Ability}>  $components
     * @param  array<int, string>  $held
     */
    public static function singleEntries(array $components, array $held, bool $mixed): Htmlable
    {
        $rows = [];

        foreach ($components as $component) {
            $entity = $component['entity'];
            $ability = $component['ability'];
            $granted = self::holds($entity, $ability, $held);

            $rows[] = [
                'name' => PermissionKey::for($entity, $ability),
                'key' => $entity->key,
                'entity' => $entity->label,
                'ability' => PermissionLabel::ability($ability->name),
                'scope' => AbilityScope::for($ability->name)->value,
                'granted' => $granted,
                'state' => self::state($granted),
            ];
        }

        return view('filament-permissions::permission-single-entries', [
            'components' => $rows,
            'mixed' => $mixed,
        ]);
    }

    /** @param  array<int, array{entity: Entity, ability: Ability}>  $components */
    public static function mixedAbilities(array $components): bool
    {
        $names = array_map(
            static fn (array $component): string => $component['ability']->name,
            $components,
        );

        return count(array_unique($names)) > 1;
    }

    /**
     * @param  array<int, Ability>  $abilities
     * @param  array<int, string>  $held
     */
    public static function grantBar(Entity $entity, array $abilities, array $held, bool $large = false): Htmlable
    {
        $groups = [];

        foreach (PermissionMatrixLayout::bands($abilities) as $scope => $inScope) {
            $segments = [];

            foreach ($inScope as $ability) {
                $granted = self::holds($entity, $ability, $held);

                $segments[] = [
                    'granted' => $granted,
                    'title' => trans('filament-permissions::roles.tooltips.segment', [
                        'ability' => PermissionLabel::ability($ability->name),
                        'state' => self::state($granted),
                    ]),
                ];
            }

            $groups[] = ['scope' => $scope, 'segments' => $segments];
        }

        return view('filament-permissions::grant-bar', [
            'groups' => $groups,
            'large' => $large,
        ]);
    }

    /**
     * @param  array<int, string>  $held  the permission names this role holds
     * @return array<int, array{scope: string, label: string, granted: int, declared: int}>
     */
    public static function composition(PermissionCatalog $catalog, array $held): array
    {
        $rows = [];

        foreach (AbilityScope::ordered() as $scope) {
            $declared = 0;
            $granted = 0;

            foreach ($catalog->entities() as $entity) {
                foreach ($catalog->abilitiesFor($entity->key) as $ability) {
                    if (AbilityScope::for($ability->name) !== $scope) {
                        continue;
                    }

                    $declared++;

                    if (self::holds($entity, $ability, $held)) {
                        $granted++;
                    }
                }
            }

            if ($declared === 0) {
                continue;
            }

            $rows[] = [
                'scope' => $scope->value,
                'label' => PermissionLabel::scope($scope),
                'granted' => $granted,
                'declared' => $declared,
            ];
        }

        return $rows;
    }

    /** @param  array<int, Ability>  $abilities */
    public static function legend(array $abilities): Htmlable
    {
        $scopes = [];

        foreach (array_keys(PermissionMatrixLayout::bands($abilities)) as $scope) {
            $case = AbilityScope::from($scope);

            $scopes[] = [
                'scope' => $scope,
                'label' => PermissionLabel::scope($case),
                'caption' => PermissionLabel::scopeCaption($case),
            ];
        }

        return view('filament-permissions::scope-legend', ['scopes' => $scopes]);
    }

    /**
     * @return array<int, array{scope: string, label: string}>
     */
    private static function legendScopes(): array
    {
        $legend = [];

        foreach (AbilityScope::ordered() as $scope) {
            $legend[] = ['scope' => $scope->value, 'label' => PermissionLabel::scopeCaption($scope)];
        }

        return $legend;
    }

    /**
     * @param  array<int, Ability>  $columns
     * @param  array<int, Ability>  $declared
     * @param  array<int, string>  $held
     * @return array<int, array{scope: string, label: string, cells: array<int, array{name: string|null, granted: bool, short: string, title: string, label: string}>}>
     */
    private static function entryCells(Entity $entity, array $columns, array $declared, array $held): array
    {
        $names = self::names($declared);

        $groups = [];

        foreach (PermissionMatrixLayout::bands($columns) as $scope => $inScope) {
            $cells = [];

            foreach ($inScope as $ability) {
                $declares = in_array($ability->name, $names, strict: true);
                $granted = $declares && self::holds($entity, $ability, $held);
                $label = PermissionLabel::ability($ability->name);
                $state = self::state($granted);

                $cells[] = [
                    'name' => $declares ? PermissionKey::for($entity, $ability) : null,
                    'granted' => $granted,
                    'short' => $label,
                    'title' => trans('filament-permissions::roles.tooltips.segment', [
                        'ability' => $label,
                        'state' => $state,
                    ]),
                    'label' => trans('filament-permissions::roles.grid.cell', [
                        'entity' => $entity->label,
                        'ability' => $label,
                        'state' => $state,
                    ]),
                ];
            }

            $groups[] = ['scope' => $scope, 'label' => PermissionLabel::scope(AbilityScope::from($scope)), 'cells' => $cells];
        }

        return $groups;
    }

    /**
     * @param  array<int, Ability>  $columns
     * @return array<string, mixed>
     */
    private static function head(array $columns): array
    {
        return [
            'head' => self::columnGroups($columns),
            'entityCaption' => trans('filament-permissions::roles.grid.entity'),
            'grantedCaption' => trans('filament-permissions::roles.grid.granted'),
            'bulk' => trans('filament-permissions::roles.grid.bulk'),
            'bulkHint' => trans('filament-permissions::roles.grid.bulk_hint'),
        ];
    }

    /**
     * @param  array<int, Ability>  $abilities
     * @return array<int, string>
     */
    private static function names(array $abilities): array
    {
        return array_map(static fn (Ability $ability): string => $ability->name, $abilities);
    }

    /** @param  array<int, string>  $held */
    private static function holds(Entity $entity, Ability $ability, array $held): bool
    {
        return in_array(PermissionKey::for($entity, $ability), $held, strict: true);
    }

    private static function state(bool $granted): string
    {
        return trans($granted
            ? 'filament-permissions::roles.tooltips.granted'
            : 'filament-permissions::roles.tooltips.not_granted');
    }
}
