<?php

namespace App\Policies;

use App\Models\MenuItem;
use App\Models\User;

class MenuItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('SuperAdmin', 'api');
    }

    public function view(User $user, MenuItem $menuItem): bool
    {
        return $user->can('menu_items.show');
    }

    public function create(User $user): bool
    {
        return $user->can('menu_items.create');
    }

    public function update(User $user, MenuItem $menuItem): bool
    {
        return $user->can('menu_items.edit');
    }

    public function delete(User $user, MenuItem $menuItem): bool
    {
        return $user->can('menu_items.delete');
    }
}
