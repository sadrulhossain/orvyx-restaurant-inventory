<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Lines are part of a recipe and have their own permissions. */
class RecipeLinePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('recipe_lines.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('recipe_lines.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('recipe_lines.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('recipe_lines.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('recipe_lines.delete');
    }
}
