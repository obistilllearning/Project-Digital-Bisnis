<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $target): bool
    {
        return $user->isAdmin() || $user->is($target);
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, User $target): bool
    {
        return $user->isOwner() || $user->is($target);
    }

    // Owner tidak boleh menghapus dirinya sendiri.
    public function delete(User $user, User $target): bool
    {
        return $user->isOwner() && ! $user->is($target);
    }
}
