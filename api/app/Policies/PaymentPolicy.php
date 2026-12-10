<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

/** Superadmin is handled by Gate::before. Attachments (proof of payment) are read with `view` and added with `update`. */
class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('payments.view');
    }

    public function view(User $user, Payment $payment): bool
    {
        return $user->checkPermissionTo('payments.view');
    }

    public function update(User $user, Payment $payment): bool
    {
        return $user->checkPermissionTo('payments.create');
    }
}
