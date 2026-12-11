<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CambiarContrasenaRequest;
use App\Http\Requests\Api\V1\PerfilRequest;
use App\Http\Resources\Api\V1\UserResource;
use Illuminate\Http\JsonResponse;

/**
 * La cuenta del propio usuario: su nombre y su contraseña. No pide permisos: cada quien edita la suya.
 */
class PerfilController extends Controller
{
    /**
     * Cambia el nombre del usuario (el correo lo cambia un administrador desde Usuarios).
     */
    public function actualizar(PerfilRequest $request): UserResource
    {
        $usuario = $request->user();
        $usuario->update($request->validated());

        return new UserResource($usuario->load(['roles.permissions', 'permissions']));
    }

    /**
     * Cambia la contraseña. Cierra las demás sesiones del usuario (otros equipos o navegadores) y conserva la actual.
     */
    public function cambiarContrasena(CambiarContrasenaRequest $request): JsonResponse
    {
        $usuario = $request->user();

        $usuario->forceFill(['password' => $request->validated('password')])->save();
        $usuario->revokeAllTokens(except: $usuario->token()?->id);

        return response()->json(['message' => 'Contraseña actualizada. Se cerraron sus otras sesiones.']);
    }
}
