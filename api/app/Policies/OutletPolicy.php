<?php

namespace App\Policies;

use App\Models\Outlet;
use App\Models\User;

/** Superadmin is handled by Gate::before. A user limited to some outlets reaches only those. */
class OutletPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('outlets.view');
    }

    public function view(User $user, Outlet $outlet): bool
    {
        return $user->checkPermissionTo('outlets.view') && $user->canAccessOutlet($outlet->id);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('outlets.create') && $user->hasAllOutlets();
    }

    public function update(User $user, Outlet $outlet): bool
    {
        return $user->checkPermissionTo('outlets.update') && $user->canAccessOutlet($outlet->id);
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('outlets.delete') && $user->hasAllOutlets();
    }
}
