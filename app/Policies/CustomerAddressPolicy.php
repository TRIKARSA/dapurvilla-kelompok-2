<?php

namespace App\Policies;

use App\Models\{CustomerAddress, User};

class CustomerAddressPolicy
{
    public function viewAny(User $user): bool
    {
        return !$user->is_admin;
    }

    public function view(User $user, CustomerAddress $address): bool
    {
        return !$user->is_admin && $address->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return !$user->is_admin;
    }

    public function update(User $user, CustomerAddress $address): bool
    {
        return !$user->is_admin && $address->user_id === $user->id;
    }

    public function delete(User $user, CustomerAddress $address): bool
    {
        return !$user->is_admin && $address->user_id === $user->id;
    }
}
