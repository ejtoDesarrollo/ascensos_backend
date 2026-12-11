<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ActivarCuentaMilitarRequest;
use App\Http\Requests\Api\V1\SolicitarCodigoMilitarRequest;
use App\Mail\CodigoActivacionMilitar;
use App\Models\CuentaMilitar;
use App\Models\PersonaAscenso;
use App\Models\User;
use App\Models\VerificacionCuentaMilitar;
use App\Support\UserAuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Un militar crea su cuenta él mismo: indica su apellido paterno, su CI y un correo; el sistema valida que sea una persona activa de
 * `personas_ascenso`, le envía un código de 6 dígitos (vence en 10 minutos, 5 intentos) y con ese código define su contraseña.
 * No hay cuentas militares creadas de antemano.
 */
class ActivacionMilitarController extends Controller
{
    private const MINUTOS_DE_VIGENCIA = 10;

    private const INTENTOS_MAXIMOS = 5;

    /**
     * Envía el código al correo indicado. Si los datos no corresponden a una sola persona activa responde el mismo error genérico,
     * para que nadie pueda averiguar qué personas existen.
     */
    public function solicitarCodigo(SolicitarCodigoMilitarRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $persona = $this->personaActiva($datos['apellido_paterno'], $datos['ci']);

        if (! $persona) {
            throw $this->datosIncorrectos();
        }

        $this->verificarCuentaDisponible($persona, $datos['email']);

        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $hash = Hash::make($codigo);

        VerificacionCuentaMilitar::updateOrCreate(
            ['persona_id' => $persona->persona_id],
            ['email' => $datos['email'], 'code_hash' => $hash, 'expires_at' => now()->addMinutes(self::MINUTOS_DE_VIGENCIA), 'attempts' => 0],
        );

        try {
            Mail::to($datos['email'])->send(new CodigoActivacionMilitar($codigo, self::MINUTOS_DE_VIGENCIA));
        } catch (TransportExceptionInterface $excepcion) {
            VerificacionCuentaMilitar::where('persona_id', $persona->persona_id)->where('code_hash', $hash)->delete();
            Log::warning('No se pudo enviar el código de activación militar.', ['exception' => $excepcion::class]);

            return response()->json(['message' => 'No pudimos enviar el código de verificación. Inténtelo más tarde.'], 503);
        }

        return response()->json(['message' => 'Enviamos un código de verificación al correo indicado. Tiene '.self::MINUTOS_DE_VIGENCIA.' minutos para ingresarlo.']);
    }

    /**
     * Crea la cuenta con la contraseña elegida si el código es correcto. Después el militar inicia sesión como cualquier usuario.
     */
    public function activar(ActivarCuentaMilitarRequest $request, UserAuditLogger $auditoria): JsonResponse
    {
        $datos = $request->validated();
        $persona = $this->personaActiva($datos['apellido_paterno'], $datos['ci']);

        if (! $persona) {
            throw $this->datosIncorrectos();
        }

        $usuario = DB::transaction(function () use ($persona, $datos, $auditoria): ?User {
            $this->verificarCuentaDisponible($persona, $datos['email']);

            $verificacion = VerificacionCuentaMilitar::where('persona_id', $persona->persona_id)
                ->where('email', $datos['email'])
                ->lockForUpdate()
                ->first();

            if (! $verificacion || $verificacion->expires_at->isPast() || $verificacion->attempts >= self::INTENTOS_MAXIMOS) {
                $verificacion?->expires_at->isPast() && $verificacion->delete();

                return null;
            }

            $verificacion->increment('attempts');

            if (! Hash::check($datos['code'], $verificacion->code_hash)) {
                return null;
            }

            $verificacion->delete();

            $usuario = User::create([
                'name' => $persona->nombre_completo ?: trim(implode(' ', array_filter([$persona->apellido_paterno, $persona->apellido_materno, $persona->nombres]))),
                'email' => $datos['email'],
                'password' => $datos['password'],
            ]);
            $usuario->assignRole(Role::findByName('militar', 'api'));

            CuentaMilitar::create([
                'user_id' => $usuario->id,
                'persona_id' => $persona->persona_id,
                'activated_at' => now(),
                'password_changed_at' => now(),
            ]);

            $auditoria->registrar(null, $usuario, 'created', ['activation' => true, 'persona_id' => $persona->persona_id], 'MILITAR');

            return $usuario;
        });

        if (! $usuario) {
            throw ValidationException::withMessages(['code' => 'El código es inválido, venció o superó el máximo de intentos. Solicite uno nuevo.']);
        }

        return response()->json(['message' => 'Cuenta activada. Ya puede iniciar sesión con su correo y su contraseña.'], 201);
    }

    /** La persona activa que tiene ese apellido paterno y ese CI; null si no hay ninguna o hay más de una. */
    private function personaActiva(string $apellidoPaterno, string $ci): ?PersonaAscenso
    {
        $personas = PersonaAscenso::query()
            ->whereRaw('LOWER(TRIM(apellido_paterno)) = LOWER(?)', [$apellidoPaterno])
            ->whereRaw('LOWER(TRIM(ci)) = LOWER(?)', [$ci])
            ->where('estado', 'Activo')
            ->limit(2)
            ->get();

        return $personas->count() === 1 ? $personas->first() : null;
    }

    /** Falla si la persona ya activó su cuenta (o su cuenta está dada de baja) o si el correo ya lo usa otro usuario. */
    private function verificarCuentaDisponible(PersonaAscenso $persona, string $email): void
    {
        $cuenta = CuentaMilitar::where('persona_id', $persona->persona_id)->with(['user' => fn ($consulta) => $consulta->withTrashed()])->first();

        if ($cuenta?->user?->trashed()) {
            throw $this->datosIncorrectos();
        }

        if ($cuenta) {
            throw ValidationException::withMessages(['email' => 'Esta cuenta ya fue activada. Ingrese con su correo electrónico y contraseña.']);
        }

        if (User::withTrashed()->whereRaw('LOWER(TRIM(email)) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['email' => 'Este correo electrónico ya está registrado.']);
        }
    }

    private function datosIncorrectos(): ValidationException
    {
        return ValidationException::withMessages(['email' => 'Los datos ingresados no son correctos.']);
    }
}
