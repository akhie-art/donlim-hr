<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected static bool $canCreateAnother = false;

    public function getTitle(): string
    {
        return 'Tambah User';
    }

    protected function afterCreate(): void
    {
        $actor = auth()->user();
        if (! $actor || UserResource::isSuperAdmin($actor)) {
            return;
        }

        $allowedIds = UserResource::manageableRoleIds($actor);
        $requestedIds = $this->record->roles()->pluck('roles.id')->map(fn ($id) => (int) $id)->all();
        $filteredIds = array_values(array_intersect($requestedIds, $allowedIds));

        if ($filteredIds === []) {
            $filteredIds = $allowedIds;
        }

        $this->record->roles()->sync($filteredIds);
    }
}
