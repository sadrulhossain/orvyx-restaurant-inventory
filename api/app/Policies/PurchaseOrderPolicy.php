<?php

namespace App\Policies;

use App\Models\PurchaseOrder;
use App\Models\User;
use App\Support\Purchasing;

/** Superadmin is handled by Gate::before. A document is edited and deleted only while it is a draft. */
class PurchaseOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('purchase_orders.view');
    }

    public function view(User $user, PurchaseOrder $document): bool
    {
        return $user->checkPermissionTo('purchase_orders.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('purchase_orders.create');
    }

    public function update(User $user, PurchaseOrder $document): bool
    {
        return $user->checkPermissionTo('purchase_orders.update');
    }

    public function delete(User $user, PurchaseOrder $document): bool
    {
        return $user->checkPermissionTo('purchase_orders.delete');
    }

    /** Moving to a status: deciding (approve, reject, send back) needs approve, the rest update. */
    public function move(User $user, PurchaseOrder $document, string $to): bool
    {
        return $user->checkPermissionTo(Purchasing::movePermission('purchase_orders', $document, $to));
    }
}
