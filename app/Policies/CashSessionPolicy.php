<?php

namespace App\Policies;

use App\Models\CashSession;
use App\Models\User;

class CashSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, CashSession $session): bool
    {
        return $user->isAdmin() || (int) $session->user_id === (int) $user->id;
    }

    // Admin bisa menutup paksa shift kasir yang lupa ditutup.
    public function forceClose(User $user, CashSession $session): bool
    {
        return $user->isAdmin() && is_null($session->closed_at);
    }
}
