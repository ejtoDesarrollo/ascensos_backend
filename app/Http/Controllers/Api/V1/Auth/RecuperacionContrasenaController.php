<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\OlvideContrasenaRequest;
use App\Http\Requests\Api\V1\RestablecerContrasenaRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Recuperar el acceso por correo, sin iniciar sesión. El enlace del correo lleva a la pantalla del frontend
 * (`FRONTEND_URL`) y vence en 60 minutos.
 */
class RecuperacionContrasenaController extends Controller
{
    /**
     * Envía el enlace al correo si pertenece a un usuario activo. La respuesta es la misma exista o no el correo,
     * para que nadie pueda averiguar qué correos están registrados.
     */
    public function solicitar(OlvideContrasenaRequest $request): JsonResponse
    {
        Password::sendResetLink($request->only('email'));

        return response()->json(['message' => 'Si el correo está registrado, le enviamos un enlace para restablecer su contraseña. Revise también la carpeta de correo no deseado.']);
    }

    /**
     * Cambia la contraseña con el enlace recibido y cierra todas las sesiones abiertas de la cuenta.
     */
    public function restablecer(RestablecerContrasenaRequest $request): JsonResponse
    {
        $estado = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $usuario, string $password): void {
                $usuario->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                $usuario->revokeAllTokens();

                event(new PasswordReset($usuario));
            },
        );

        if ($estado !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'El enlace para restablecer la contraseña no es válido o venció. Solicite uno nuevo.']);
        }

        return response()->json(['message' => 'Contraseña restablecida. Ya puede iniciar sesión.']);
    }
}
