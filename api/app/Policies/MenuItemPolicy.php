<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class MenuItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('menu_items.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('menu_items.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('menu_items.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('menu_items.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('menu_items.delete');
    }
}
