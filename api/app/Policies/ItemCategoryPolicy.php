<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class ItemCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('item_categories.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('item_categories.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('item_categories.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('item_categories.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('item_categories.delete');
    }
}
