<?php

namespace App\Policies;

use App\Models\ControlDeuda;
use App\Models\User;

/**
 * Además del permiso `control_deudas.*`, un ADMIN_INSTITUCION solo ve los controles que tiene asignados.
 */
class ControlDeudaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('control_deudas.index');
    }

    public function view(User $user, ControlDeuda $control): bool
    {
        return $user->can('control_deudas.show')
            && ControlDeuda::query()->withTrashed()->visiblesPara($user)->whereKey($control->ctrl_id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('control_deudas.create');
    }

    public function update(User $user, ControlDeuda $control): bool
    {
        return $user->can('control_deudas.edit');
    }

    public function delete(User $user, ControlDeuda $control): bool
    {
        return $user->can('control_deudas.delete');
    }

    public function restore(User $user, ControlDeuda $control): bool
    {
        return $user->can('control_deudas.delete');
    }
}
