<?php

namespace App\Policies;

use App\Models\Delivery;
use App\Models\User;

/** Superadmin is handled by Gate::before. Deliveries are made by receiving a purchase order and never edited. */
class DeliveryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('deliveries.view');
    }

    public function view(User $user, Delivery $record): bool
    {
        return $user->checkPermissionTo('deliveries.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('deliveries.create');
    }
}
