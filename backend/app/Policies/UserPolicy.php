<?php

namespace App\Policies;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_users');
    }

    public function view(User $user, User $model): bool
    {
        return $user->can('view_users') && UserResource::canManageTargetUser($user, $model);
    }

    public function create(User $user): bool
    {
        return $user->can('create_users');
    }

    public function update(User $user, User $model): bool
    {
        return $user->can('edit_users') && UserResource::canManageTargetUser($user, $model);
    }

    public function delete(User $user, User $model): bool
    {
        // Pengguna tidak dapat menghapus akunnya sendiri
        if ($user->id === $model->id) {
            return false;
        }

        return $user->can('delete_users') && UserResource::canManageTargetUser($user, $model);
    }
}
