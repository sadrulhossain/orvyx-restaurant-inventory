<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class RecipePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('recipes.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('recipes.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('recipes.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('recipes.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('recipes.delete');
    }
}
