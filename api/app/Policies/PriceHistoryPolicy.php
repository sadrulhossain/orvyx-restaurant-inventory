<?php

namespace App\Policies;

use App\Models\PriceHistory;
use App\Models\User;

/** Superadmin is handled by Gate::before. Price history is written by receiving and read here. */
class PriceHistoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('price_history.view');
    }

    public function view(User $user, PriceHistory $record): bool
    {
        return $user->checkPermissionTo('price_history.view');
    }
}
