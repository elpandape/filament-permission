<?php

declare(strict_types=1);

namespace ElPandaPe\FilamentPermission\Filament\Resources\Roles\Pages;

use ElPandaPe\FilamentPermission\Authorization\PermissionGrant;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\RoleResource;
use ElPandaPe\FilamentPermission\Filament\Resources\Roles\Schemas\RoleForm;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

final class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        // `create()` and not `new … ->save()`: stamping the current team onto a role lives in
        // spatie's static factory, and there is no `creating` hook behind it. Built by hand, a
        // role made from a tenant's panel is born with a null team, which is to say global.
        /** @var Role $record */
        $record = $this->getModel()::create(['name' => $data['name']]);

        $submitted = PermissionGrant::submitted($data['permissions'] ?? []);

        $record->syncPermissions(PermissionGrant::reconcile(
            array_keys(RoleForm::grantable()),
            $submitted,
            [],
        ));

        return $record;
    }
}
