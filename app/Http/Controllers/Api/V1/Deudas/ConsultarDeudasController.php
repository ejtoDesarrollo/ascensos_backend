<?php

namespace App\Http\Controllers\Api\V1\Deudas;

use App\Http\Controllers\Controller;
use App\Models\ControlDeuda;
use App\Models\CuentaMilitar;
use App\Models\PersonaAscenso;
use App\Models\VerificarDeuda;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Consulta de deudas: para cada persona, el estado de cada control de la gestión.
 * - Un militar solo ve a sí mismo (se ignoran los filtros que envíe).
 * - Un ADMIN_INSTITUCION busca personas y ve solo los controles que tiene asignados.
 * - Los demás (SuperAdmin, administrador) buscan personas y ven todos los controles.
 */
class ConsultarDeudasController extends Controller
{
    #[QueryParameter('ver_anio', description: 'Gestión. Por defecto, el año actual.', required: false, type: 'integer', example: 2026)]
    #[QueryParameter('grado', description: 'Grado (coincidencia parcial). No aplica a un militar.', required: false, type: 'string')]
    #[QueryParameter('especialidad', description: 'Especialidad (coincidencia parcial). No aplica a un militar.', required: false, type: 'string')]
    #[QueryParameter('paterno', description: 'Apellido paterno (coincidencia parcial). No aplica a un militar.', required: false, type: 'string')]
    #[QueryParameter('materno', description: 'Apellido materno (coincidencia parcial). No aplica a un militar.', required: false, type: 'string')]
    #[QueryParameter('nombre', description: 'Nombres (coincidencia parcial). No aplica a un militar.', required: false, type: 'string')]
    #[QueryParameter('perPage', description: 'Personas por página (máx. 100). Por defecto 10.', required: false, type: 'integer', example: 10)]
    public function index(Request $request): AnonymousResourceCollection
    {
        $usuario = $request->user();
        abort_unless($usuario->can('deudas.consultar'), 403, 'No tiene permiso para consultar deudas.');

        $datos = $request->validate([
            'ver_anio' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $anio = (int) ($datos['ver_anio'] ?? now()->year);

        $personas = PersonaAscenso::query();

        if ($usuario->hasRole('militar', 'api')) {
            $personaId = CuentaMilitar::where('user_id', $usuario->id)->value('persona_id');
            abort_if($personaId === null, 403, 'El usuario militar no tiene una persona asociada.');
            $personas->where('persona_id', $personaId);
        } else {
            $like = $personas->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';

            foreach (['grado' => 'grado_descripcion', 'especialidad' => 'especialidad_descripcion', 'paterno' => 'apellido_paterno', 'materno' => 'apellido_materno', 'nombre' => 'nombres'] as $filtro => $columna) {
                $personas->when(filled($request->input($filtro)), fn (Builder $q) => $q->where($columna, $like, '%'.trim((string) $request->input($filtro)).'%'));
            }
        }

        $pagina = $personas->orderBy('grado_id')->orderBy('apellido_paterno')->orderBy('apellido_materno')->orderBy('nombres')
            ->paginate((int) ($datos['perPage'] ?? 10));

        $controles = ControlDeuda::query()->activos()->deLaGestion($anio)->visiblesPara($usuario)->orderBy('ctrl_cod')->get();
        $verificaciones = VerificarDeuda::query()
            ->where('ver_anio', $anio)
            ->whereIn('persona_id', $pagina->pluck('persona_id'))
            ->whereIn('ctrl_id', $controles->pluck('ctrl_id'))
            ->get()
            ->groupBy('persona_id');

        $pagina->through(function (PersonaAscenso $persona) use ($controles, $verificaciones): array {
            $deLaPersona = ($verificaciones->get($persona->persona_id) ?? collect())->keyBy('ctrl_id');
            $deudas = $controles->map(function (ControlDeuda $control) use ($deLaPersona): array {
                $verificacion = $deLaPersona->get($control->ctrl_id);

                return [
                    'ctrl_id' => $control->ctrl_id,
                    'ctrl_cod' => $control->ctrl_cod,
                    'ctrl_descripcion' => $control->ctrl_descripcion,
                    'ctrl_abreviatura' => $control->ctrl_abreviatura,
                    'ver_id' => $verificacion?->ver_id,
                    'ver_estado' => $verificacion?->ver_estado ?? VerificarDeuda::SIN_OBSERVACIONES,
                    'ver_observacion' => $verificacion?->ver_observacion,
                    'tiene_documento' => $verificacion?->ver_documento !== null,
                    'ver_fecha' => $verificacion?->ver_fecha,
                ];
            })->values();

            return [
                'persona_id' => $persona->persona_id,
                'grado_descripcion' => $persona->grado_descripcion,
                'especialidad_descripcion' => $persona->especialidad_descripcion,
                'apellido_paterno' => $persona->apellido_paterno,
                'apellido_materno' => $persona->apellido_materno,
                'nombres' => $persona->nombres,
                'nombre_completo' => $persona->nombre_completo,
                'con_observaciones' => $deudas->where('ver_estado', VerificarDeuda::CON_OBSERVACIONES)->count(),
                'deudas' => $deudas,
            ];
        });

        return JsonResource::collection($pagina);
    }
}
