<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Support\PermissionDefinition;
use Filament\Resources\Pages\EditRecord;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected array $permissionsToSync = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['permissions'] = $this->record->permissions()->pluck('name')->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $allowed = PermissionDefinition::permissionNamesForUser(auth()->user());
        $requested = is_array($data['permissions'] ?? null) ? $data['permissions'] : [];
        $this->permissionsToSync = array_values(array_intersect($requested, $allowed));
        unset($data['permissions']);

        return $data;
    }

    protected function afterSave(): void
    {
        if (is_array($this->permissionsToSync)) {
            $this->record->syncPermissions($this->permissionsToSync);
        }
    }
}
