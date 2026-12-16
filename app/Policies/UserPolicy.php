<?php

namespace App\Policies;

use App\Models\User;
use App\Support\UserManagementAuthorizer;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return UserManagementAuthorizer::canManageAccounts($actor);
    }

    public function create(User $actor): bool
    {
        return UserManagementAuthorizer::canManageAccounts($actor);
    }

    public function update(User $actor, User $target): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        return UserManagementAuthorizer::canAssignRole($actor, $target->roles->first()?->name);
    }

    public function delete(User $actor, User $target): bool
    {
        return $this->update($actor, $target);
    }
}
