<?php

namespace App\Policies;

use App\Models\User;
use App\Support\UserManagementAuthorizer;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return UserManagementAuthorizer::canViewAccounts($actor);
    }

    public function create(User $actor): bool
    {
        return UserManagementAuthorizer::canManageAccounts($actor);
    }

    public function update(User $actor, User $target): bool
    {
        return UserManagementAuthorizer::canManageTarget($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        return $this->update($actor, $target);
    }
}
