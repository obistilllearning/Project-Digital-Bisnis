<?php

namespace App\Policies;

use App\Models\Tax;
use App\Models\User;

class TaxPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Tax $tax): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Tax $tax): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Tax $tax): bool
    {
        return $user->isAdmin();
    }
}
