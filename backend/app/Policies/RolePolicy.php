<?php

namespace App\Policies;

use App\Filament\Resources\Users\UserResource;
use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_roles');
    }

    public function view(User $user, Role $role): bool
    {
        if (! UserResource::isSuperAdmin($user)) {
            if (! in_array((int) $role->id, UserResource::manageableRoleIds($user), true)) {
                return false;
            }
        }

        return $user->can('view_roles');
    }

    public function create(User $user): bool
    {
        return $user->can('create_roles');
    }

    public function update(User $user, Role $role): bool
    {
        if (! UserResource::isSuperAdmin($user)) {
            if (! in_array((int) $role->id, UserResource::manageableRoleIds($user), true)) {
                return false;
            }
        }

        return $user->can('edit_roles');
    }

    public function delete(User $user, Role $role): bool
    {
        if (in_array($role->name, ['Super Admin', 'super_admin'], true)) {
            return false;
        }

        if (! UserResource::isSuperAdmin($user)) {
            if (! in_array((int) $role->id, UserResource::manageableRoleIds($user), true)) {
                return false;
            }
        }

        return $user->can('delete_roles');
    }
}
