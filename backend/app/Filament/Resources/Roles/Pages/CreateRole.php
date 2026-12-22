<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Support\PermissionDefinition;
use Filament\Resources\Pages\CreateRecord;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    protected array $permissionsToSync = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $allowed = PermissionDefinition::permissionNamesForUser(auth()->user());
        $requested = is_array($data['permissions'] ?? null) ? $data['permissions'] : [];
        $this->permissionsToSync = array_values(array_intersect($requested, $allowed));
        unset($data['permissions']);
        $data['created_by_user_id'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        if (is_array($this->permissionsToSync)) {
            $this->record->syncPermissions($this->permissionsToSync);
        }
    }

    protected static bool $canCreateAnother = false;
    public function getTitle(): string
    {
        return 'Tambah Peran';
    }
}
