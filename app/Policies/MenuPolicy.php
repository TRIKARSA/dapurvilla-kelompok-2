<?php

namespace App\Policies;

use App\Models\{Menu, User};

/**
 * Every ability is declared on purpose: Filament allows an action whose policy method is missing.
 * Admins may view, create, update and delete (hard delete through MenuCatalog::delete). Restoring,
 * force-deleting, replicating and reordering do not exist for menus and stay denied.
 */
class MenuPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function view(User $user, Menu $menu): bool
    {
        return (bool) $user->is_admin;
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function update(User $user, Menu $menu): bool
    {
        return (bool) $user->is_admin;
    }

    public function delete(User $user, Menu $menu): bool
    {
        return (bool) $user->is_admin;
    }

    /** No bulk delete: Filament's bulk action would call $record->delete() directly and skip MenuCatalog's photo handling. */
    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, Menu $menu): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, Menu $menu): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, Menu $menu): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
