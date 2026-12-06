<?php

namespace App\Policies;

use App\Models\{Order, User};

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $user->is_admin || $user->id === $order->user_id;
    }

    public function updateCustomerActions(User $user, Order $order): bool
    {
        return !$user->is_admin && $user->id === $order->user_id;
    }
}
