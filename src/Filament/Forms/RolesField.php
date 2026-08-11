<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament\Forms;

use ElPandaPe\FilamentPermission\Authorization\AssignableRole;
use Filament\Forms\Components\CheckboxList;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Contracts\Role as RoleContract;
use Spatie\Permission\Models\Role;

/**
 * The roles of a record, as a field of the form that creates it — where a relation manager
 * cannot go, since it needs a record to hang off.
 *
 * A role beyond the editor's reach is shown disabled rather than hidden, and stays checked
 * if the record holds it: a field offering only what you may grant would silently demote
 * anybody holding more than you.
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
            ->bulkToggleable()
            ->columns(2);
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

    private static function keyOf(Model $role): string
    {
        /** @var scalar $key */
        $key = $role->getKey();

        return (string) $key;
    }
}
