<?php

namespace App\Policies;

use App\Models\Requisition;
use App\Models\User;
use App\Support\Purchasing;

/** Superadmin is handled by Gate::before. A document is edited and deleted only while it is a draft. */
class RequisitionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('requisitions.view');
    }

    public function view(User $user, Requisition $document): bool
    {
        return $user->checkPermissionTo('requisitions.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('requisitions.create');
    }

    public function update(User $user, Requisition $document): bool
    {
        return $user->checkPermissionTo('requisitions.update');
    }

    public function delete(User $user, Requisition $document): bool
    {
        return $user->checkPermissionTo('requisitions.delete');
    }

    /** Moving to a status: deciding (approve, reject, send back) needs approve, the rest update. */
    public function move(User $user, Requisition $document, string $to): bool
    {
        return $user->checkPermissionTo(Purchasing::movePermission('requisitions', $document, $to));
    }
}
