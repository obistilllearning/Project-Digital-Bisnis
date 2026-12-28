<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    // Kasir hanya boleh melihat order miliknya; admin/owner semua.
    public function view(User $user, Order $order): bool
    {
        return $user->isAdmin() || (int) $order->kasir_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    // Order immutable — perubahan lewat aksi khusus (refund).
    public function update(User $user, Order $order): bool
    {
        return false;
    }

    public function delete(User $user, Order $order): bool
    {
        return $user->isOwner();
    }

    public function refund(User $user, Order $order): bool
    {
        return $user->isOwner() && $order->status === Order::STATUS_PAID;
    }
}
