<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament\Resources\Roles\Pages;

use ElPandaPe\FilamentPermission\Authorization\CurrentUser;
use ElPandaPe\FilamentPermission\Authorization\PermissionGrant;
use ElPandaPe\FilamentPermission\Authorization\PrivilegedRole;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\RoleResource;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Schemas\RoleForm;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    /**
     * `permissions` is not a column, so nothing fills the checkboxes unless this does:
     * without it the screen opens with every box empty and the first save wipes the role.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Role $role */
        $role = $this->getRecord();

        /** @var array<int, string> $held */
        $held = $role->permissions->pluck('name')->all();

        $data['permissions'] = RoleForm::stateFor($held);

        return $data;
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Role $role */
        $role = $record;

        $this->guardPrivilegedRole($role);
        $this->guardOwnRole($role);

        $role->fill(['name' => $data['name']])->save();

        $submitted = PermissionGrant::submitted($data['permissions'] ?? []);

        /** @var array<int, string> $held */
        $held = $role->permissions->pluck('name')->all();

        $role->syncPermissions(PermissionGrant::reconcile(
            array_keys(RoleForm::grantable()),
            $submitted,
            $held,
        ));

        return $role;
    }

    /**
     * `EditRecord` calls this from both `mount()` and `hydrate()`, so the guards run again
     * on the request that saves, not only on the one that opens the screen.
     */
    protected function authorizeAccess(): void
    {
        parent::authorizeAccess();

        /** @var Role $role */
        $role = $this->getRecord();

        $this->guardPrivilegedRole($role);
        $this->guardOwnRole($role);
    }

    private function guardPrivilegedRole(Role $record): void
    {
        if (PrivilegedRole::is($record->name)) {
            throw new AccessDeniedHttpException(trans('filament-permissions::roles.exceptions.cannot_edit_privileged_role'));
        }
    }

    private function guardOwnRole(Role $record): void
    {
        if (CurrentUser::holdsRole($record->name)) {
            throw new AccessDeniedHttpException(trans('filament-permissions::roles.exceptions.cannot_edit_own_role'));
        }
    }
}
