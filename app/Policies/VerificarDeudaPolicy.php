<?php

namespace App\Policies;

use App\Models\ControlDeuda;
use App\Models\CuentaMilitar;
use App\Models\User;
use App\Models\VerificarDeuda;

/**
 * Además del permiso `verificar_deudas.*`, un ADMIN_INSTITUCION solo trabaja con los controles que tiene asignados.
 * Un militar puede descargar el documento de sus propias verificaciones.
 */
class VerificarDeudaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('verificar_deudas.index');
    }

    public function view(User $user, VerificarDeuda $verificacion): bool
    {
        return $user->can('verificar_deudas.show') && $this->atiendeElControl($user, $verificacion);
    }

    public function create(User $user): bool
    {
        return $user->can('verificar_deudas.create');
    }

    public function delete(User $user, VerificarDeuda $verificacion): bool
    {
        return $user->can('verificar_deudas.delete') && $this->atiendeElControl($user, $verificacion);
    }

    public function restore(User $user, VerificarDeuda $verificacion): bool
    {
        return $this->delete($user, $verificacion);
    }

    public function descargarDocumento(User $user, VerificarDeuda $verificacion): bool
    {
        if ($this->view($user, $verificacion)) {
            return true;
        }

        return $user->can('deudas.consultar')
            && CuentaMilitar::where('user_id', $user->id)->where('persona_id', $verificacion->persona_id)->exists();
    }

    private function atiendeElControl(User $user, VerificarDeuda $verificacion): bool
    {
        return ControlDeuda::query()->withTrashed()->visiblesPara($user)->whereKey($verificacion->ctrl_id)->exists();
    }
}
