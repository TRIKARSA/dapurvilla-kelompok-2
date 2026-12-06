<?php

namespace App\Policies;

use App\Models\{Document, Order, User};

class DocumentPolicy
{
    public function view(User $user, Document $document): bool
    {
        return $user->is_admin || Order::whereKey($document->order_id)->where('user_id', $user->id)->exists();
    }
}
