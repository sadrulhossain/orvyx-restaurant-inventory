<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('users.view');
    }

    public function view(User $user, User $target): bool
    {
        return $user->checkPermissionTo('users.view');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('users.create');
    }

    /** Only a superadmin may change a superadmin account; a user limited to outlets only users within them. */
    public function update(User $user, User $target): bool
    {
        return $user->checkPermissionTo('users.update') && ($user->isSuperadmin() || ! $target->isSuperadmin())
            && $user->coversOutletsOf($target);
    }

    /** Nobody suspends themselves; a superadmin is never suspended. */
    public function suspend(User $user, User $target): bool
    {
        return ($user->isSuperadmin() || $user->checkPermissionTo('users.update')) && $user->isNot($target) && ! $target->isSuperadmin()
            && $user->coversOutletsOf($target);
    }

    /** Sessions of another account follow the update rule. */
    public function manageSessions(User $user, User $target): bool
    {
        return $this->update($user, $target);
    }

    /** Nobody deletes their own account; a superadmin is never deleted. */
    public function delete(User $user, User $target): bool
    {
        return ($user->isSuperadmin() || $user->checkPermissionTo('users.delete'))
            && $user->isNot($target)
            && ! $target->isSuperadmin()
            && $user->coversOutletsOf($target);
    }
}
