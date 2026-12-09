<?php

namespace App\Policies;

use App\Models\StorageArea;
use App\Models\User;

/** Superadmin is handled by Gate::before. A user limited to some outlets reaches only their areas. */
class StorageAreaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('storage_areas.view');
    }

    public function view(User $user, StorageArea $area): bool
    {
        return $user->checkPermissionTo('storage_areas.view') && $user->canAccessOutlet($area->outlet_id);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('storage_areas.create');
    }

    public function update(User $user, StorageArea $area): bool
    {
        return $user->checkPermissionTo('storage_areas.update') && $user->canAccessOutlet($area->outlet_id);
    }

    public function delete(User $user, StorageArea $area): bool
    {
        return $user->checkPermissionTo('storage_areas.delete') && $user->canAccessOutlet($area->outlet_id);
    }
}
