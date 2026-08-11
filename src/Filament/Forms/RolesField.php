<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament\Forms;

use ElPandaPe\FilamentPermission\Authorization\AssignableRole;
use Filament\Forms\Components\CheckboxList;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\Permission\Contracts\Role as RoleContract;
use Spatie\Permission\Models\Role;

/**
 * The roles of a record, as a field of the form that creates it — where a relation manager
 * cannot go, since it needs a record to hang off.
 *
 * A role beyond the editor's reach is shown disabled and stays checked if the record holds
 * it: a field offering only what you may grant would silently demote anybody holding more
 * than you. That takes two things beyond `disableOptionWhen()`, both measured rather than
 * assumed:
 *
 * - `in()` is widened to every role, because `CheckboxList` builds that rule from the
 *   **enabled** options and would otherwise refuse to save a record holding a locked one —
 *   «The selected roles is invalid», with nothing on screen to act on.
 * - the write is taken over, because widening the rule alone would let a request check a
 *   locked role that the record never held. What is saved is what the editor may hand out,
 *   plus what the record already held and they cannot touch. The request decides neither.
 */
final class RolesField
{
    public static function make(string $name = 'roles'): CheckboxList
    {
        $assignable = self::assignable();

        return CheckboxList::make($name)
            ->label(trans('filament-permissions::roles.field.label'))
            ->helperText(trans('filament-permissions::roles.field.note'))
            ->relationship('roles', 'name')
            ->descriptions(self::descriptions())
            ->disableOptionWhen(static fn (string $value): bool => ! in_array($value, $assignable, strict: true))
            ->in(self::all())
            ->saveRelationshipsUsing(static function (CheckboxList $component, mixed $state) use ($assignable): void {
                /** @var BelongsToMany<Model, Model, Pivot, string> $relationship */
                $relationship = $component->getRelationship();

                /** @var array<int, mixed> $sent */
                $sent = is_array($state) ? $state : [];

                $wanted = array_intersect(array_map(self::asKey(...), $sent), $assignable);

                // What the record already holds and this editor cannot hand out, so cannot
                // take away either: read off the relationship rather than the model, which
                // carries `roles()` only through a trait the analyser cannot see.
                $held = array_map(self::asKey(...), $relationship->pluck($relationship->getRelated()->getKeyName())->all());

                $relationship->sync([...array_values($wanted), ...array_values(array_diff($held, $assignable))]);
            })
            ->bulkToggleable()
            ->columns(2);
    }

    /** @return array<int, string> every role's key, which is what the `in` rule accepts */
    private static function all(): array
    {
        return array_map(self::keyOf(...), self::roles());
    }

    /** @return array<int, string> the keys of the roles this editor may hand over */
    private static function assignable(): array
    {
        $keys = [];

        foreach (self::roles() as $role) {
            if (AssignableRole::is($role)) {
                $keys[] = self::keyOf($role);
            }
        }

        return $keys;
    }

    /** @return array<string, string> what each role carries, under its name */
    private static function descriptions(): array
    {
        $descriptions = [];

        foreach (self::roles() as $role) {
            $count = $role->permissions()->count();

            $descriptions[self::keyOf($role)] = trans_choice('filament-permissions::roles.field.carries', $count, ['count' => $count]);
        }

        return $descriptions;
    }

    /** @return array<int, RoleContract&Model> */
    private static function roles(): array
    {
        /** @var array<int, RoleContract&Model> $roles */
        $roles = Role::query()->with('permissions')->orderBy('name')->get()->all();

        return $roles;
    }

    private static function asKey(mixed $key): string
    {
        return (string) (is_scalar($key) ? $key : '');
    }

    private static function keyOf(Model $role): string
    {
        /** @var scalar $key */
        $key = $role->getKey();

        return (string) $key;
    }
}
