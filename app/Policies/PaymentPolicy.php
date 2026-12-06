<?php

namespace App\Policies;

use App\Models\{Order, Payment, User};

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        return !$user->is_admin && Order::whereKey($payment->order_id)->where('user_id', $user->id)->exists();
    }

    public function submit(User $user, Order $order): bool
    {
        return !$user->is_admin && $user->id === $order->user_id;
    }
}
