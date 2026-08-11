<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Catalog;

use Illuminate\Support\Js;
use Illuminate\Support\Str;

final class PermissionMatrixLayout
{
    public const int COLLAPSE_THRESHOLD = 6;

    /**
     * Filament's section component listens for the `collapse-section` and
     * `expand-section` window events addressed by this id.
     */
    public static function cardId(Entity $entity): string
    {
        return 'permission-card-'.$entity->key;
    }

    /**
     * @param  array<int, Ability>  $abilities
     * @return array<string, array<int, Ability>>
     */
    public static function bands(array $abilities): array
    {
        $bands = [];

        foreach (AbilityScope::ordered() as $scope) {
            $inScope = array_values(array_filter(
                $abilities,
                fn (Ability $ability): bool => AbilityScope::for($ability->name) === $scope,
            ));

            if ($inScope === []) {
                continue;
            }

            $bands[$scope->value] = $inScope;
        }

        return $bands;
    }

    public static function groupCardId(EntityOrigin $origin): string
    {
        return 'permission-card-group-'.$origin->value;
    }

    public static function gridCardId(EntityOrigin $origin): string
    {
        return 'permission-card-grid-'.$origin->value;
    }

    public static function drawsGrid(EntityOrigin $origin): bool
    {
        return $origin === EntityOrigin::Resource;
    }

    /**
     * @param  array<int, Ability>  $abilities  every row's abilities, repeats included
     * @return array<int, Ability>
     */
    public static function columns(array $abilities): array
    {
        $unique = [];

        foreach ($abilities as $ability) {
            $unique[$ability->name] ??= $ability;
        }

        $columns = [];

        foreach (self::bands(array_values($unique)) as $inScope) {
            $columns = [...$columns, ...$inScope];
        }

        return $columns;
    }

    /**
     * `$abilityCount` must count declared abilities, never the subset the viewer may grant:
     * the subset lays the same panel out differently for two people.
     *
     * @param  array<int, Entity>  $entities
     * @param  callable(Entity): int  $abilityCount
     * @return array{multi: array<int, Entity>, single: array<int, Entity>}
     */
    public static function partition(array $entities, callable $abilityCount): array
    {
        $multi = [];
        $single = [];

        foreach ($entities as $entity) {
            if ($abilityCount($entity) === 1) {
                $single[] = $entity;

                continue;
            }

            $multi[] = $entity;
        }

        return ['multi' => $multi, 'single' => $single];
    }

    /**
     * @param  array<int, Entity>  $entities
     * @return array<string, string>
     */
    /**
     * What a grid row answers to when the toolbar folds everything.
     *
     * It is not `cardId()`: that one names a card of an entity's own, and a grid row is a
     * row. They would collide the day a panel drew the same entity both ways.
     */
    public static function rowId(Entity $entity): string
    {
        return 'permission-row-'.$entity->key;
    }

    /**
     * @param  array<int, Entity>  $entities
     * @return array<string, string>
     */
    public static function groupSearchAttributes(array $entities): array
    {
        return ['x-show' => self::groupSearchJs($entities)];
    }

    /**
     * The same condition on its own, for the views that carry it themselves rather than
     * through a component's attributes.
     *
     * @param  array<int, Entity>  $entities
     */
    public static function groupSearchJs(array $entities): string
    {
        $needles = Js::from(array_map(self::searchableText(...), $entities));

        return "query.length === 0 || {$needles}.some((needle) => needle.includes(query.toLowerCase()))";
    }

    public static function badgeColor(int $granted, int $total): string
    {
        return match (true) {
            $granted === 0 => 'gray',
            $granted === $total => 'success',
            default => 'warning',
        };
    }

    /**
     * Hidden client-side, not server-side: filtered-out cards and rows stay in the DOM and
     * keep their form state.
     */
    public static function searchJs(Entity $entity): string
    {
        $needle = Js::from(self::searchableText($entity));

        return "query.length === 0 || {$needle}.includes(query.toLowerCase())";
    }

    /** @return array<string, string> */
    public static function searchAttributes(Entity $entity): array
    {
        return ['x-show' => self::searchJs($entity)];
    }

    /**
     * `x-bind:style`, never `x-bind:class`: Filament's tab button hard-codes an
     * `x-bind:class` and the merged duplicate is silently ignored. `tab` is Filament's own
     * Alpine property.
     *
     * @param  array<int, Entity>  $entities
     * @return array<string, string>
     */
    public static function tabMatchAttributes(string $tabKey, array $entities): array
    {
        $key = Js::from($tabKey);
        $needles = Js::from(array_map(self::searchableText(...), $entities));

        return [
            'x-bind:style' => "query.length > 0 && tab !== {$key} && {$needles}.some((needle) => needle.includes(query.toLowerCase())) ? 'box-shadow: inset 0 0 0 1px var(--warning-500);' : ''",
        ];
    }

    /**
     * `forEach()` and not a `for` loop: Alpine evaluates `x-on:click` as an
     * expression, and a `for` statement throws `SyntaxError: Unexpected token 'for'`.
     *
     * @param  array<int, string>  $ids
     */
    public static function dispatchAllJs(string $event, array $ids): string
    {
        return sprintf(
            '%s.forEach((cardId) => window.dispatchEvent(new CustomEvent(%s, { detail: { id: cardId } })))',
            Js::from($ids),
            Js::from($event),
        );
    }

    private static function searchableText(Entity $entity): string
    {
        return Str::lower($entity->label.' '.$entity->key);
    }
}
