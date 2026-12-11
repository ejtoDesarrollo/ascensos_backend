<?php

namespace App\Policies;

use App\Models\User;

/**
 * Además del permiso `users.*`, un usuario con rol SuperAdmin solo puede ser modificado por otro SuperAdmin,
 * y nadie puede desactivarse a sí mismo.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.index');
    }

    public function view(User $user, User $model): bool
    {
        return $user->can('users.show');
    }

    public function create(User $user): bool
    {
        return $user->can('users.create');
    }

    public function update(User $user, User $model): bool
    {
        return $user->can('users.edit') && $this->canManage($user, $model);
    }

    public function delete(User $user, User $model): bool
    {
        return $user->can('users.delete') && $user->isNot($model) && $this->canManage($user, $model);
    }

    public function restore(User $user, User $model): bool
    {
        return $user->can('users.delete') && $this->canManage($user, $model);
    }

    private function canManage(User $user, User $model): bool
    {
        return ! $model->hasRole('SuperAdmin', 'api') || $user->hasRole('SuperAdmin', 'api');
    }
}
