<?php

namespace App\Policies;

use App\Models\ProyeccionAscenso;
use App\Models\User;

class ProyeccionAscensoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('proyecciones.index');
    }

    public function view(User $user, ProyeccionAscenso $proyeccion): bool
    {
        return $user->can('proyecciones.show');
    }

    public function create(User $user): bool
    {
        return $user->can('proyecciones.create');
    }

    public function update(User $user, ProyeccionAscenso $proyeccion): bool
    {
        return $user->can('proyecciones.edit');
    }

    public function delete(User $user, ProyeccionAscenso $proyeccion): bool
    {
        return $user->can('proyecciones.delete');
    }

    public function restore(User $user, ProyeccionAscenso $proyeccion): bool
    {
        return $user->can('proyecciones.delete');
    }
}
