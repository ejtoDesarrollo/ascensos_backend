<?php

namespace App\Policies;

use App\Models\Archivo;
use App\Models\User;

/**
 * Subir y descargar archivos tiene sus propios permisos (`archivos.create`, `archivos.show`).
 * Si en un sistema conviene que quien registra un módulo pueda adjuntar, se amplía aquí
 * (por ejemplo `canAny(['archivos.create', 'personas.create'])`).
 */
class ArchivoPolicy
{
    public function create(User $user): bool
    {
        return $user->can('archivos.create');
    }

    public function view(User $user, Archivo $archivo): bool
    {
        return $user->can('archivos.show');
    }
}
