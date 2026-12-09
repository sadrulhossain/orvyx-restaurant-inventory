<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Permissions are declared in config/permissions.php. */
class SupplierItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('supplier_items.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('supplier_items.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('supplier_items.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('supplier_items.update');
    }

    public function delete(User $user): bool
    {
        return $user->checkPermissionTo('supplier_items.delete');
    }
}
