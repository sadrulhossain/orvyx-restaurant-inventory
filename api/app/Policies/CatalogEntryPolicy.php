<?php

namespace App\Policies;

use App\Models\User;

/** Superadmin is handled by Gate::before. Entries are switched off, never deleted. */
class CatalogEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('catalog_entries.view');
    }

    public function view(User $user): bool
    {
        return $user->checkPermissionTo('catalog_entries.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('catalog_entries.create');
    }

    public function update(User $user): bool
    {
        return $user->checkPermissionTo('catalog_entries.update');
    }
}
