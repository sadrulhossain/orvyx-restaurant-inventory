<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

/** Superadmin is handled by Gate::before. Invoices are created with a delivery and read here. */
class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('invoices.view');
    }

    public function view(User $user, Invoice $record): bool
    {
        return $user->checkPermissionTo('invoices.view');
    }
}
