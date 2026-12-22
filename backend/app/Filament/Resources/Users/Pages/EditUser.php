<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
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
