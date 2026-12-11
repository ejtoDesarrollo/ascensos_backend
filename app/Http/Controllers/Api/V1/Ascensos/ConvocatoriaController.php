<?php

namespace App\Http\Controllers\Api\V1\Ascensos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ResultadoAscensoRequest;
use App\Http\Resources\Api\V1\AscensoResultadoResource;
use App\Models\AscensoResultado;
use App\Models\PersonaAscenso;
use App\Models\ProyeccionAscenso;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Convocatoria: los resultados del proceso de ascenso de cada gestión. Se generan al procesar la proyección de esa gestión
 * y después se resuelven uno a uno: ascendido (con su grado nuevo y fecha) o resagado (con su motivo).
 */
class ConvocatoriaController extends Controller
{
    #[QueryParameter('gestion', description: 'Solo los resultados de esta gestión.', required: false, type: 'integer', example: 2026)]
    #[QueryParameter('estado_ascenso', description: 'Estado de la persona en la proyección al procesarla.', required: false, type: 'string')]
    #[QueryParameter('estado_proceso', description: '`proceso` (pendiente), `ascendido` o `resagado`.', required: false, type: 'string')]
    #[QueryParameter('q', description: 'Busca en nombre, CI, grado y especialidad de la persona.', required: false, type: 'string')]
    #[QueryParameter('perPage', description: 'Resultados por página (máx. 100). Si se omite, devuelve todos.', required: false, type: 'integer', example: 25)]
    public function index(): AnonymousResourceCollection
    {
        abort_unless(request()->user()->can('convocatoria.index'), 403);

        $resultados = AscensoResultado::query()->with('persona')
            ->when(filled(request('gestion')), fn (Builder $q) => $q->where('gestion', (int) request('gestion')))
            ->when(filled(request('estado_ascenso')), fn (Builder $q) => $q->where('estado_ascenso', request('estado_ascenso')))
            ->when(filled(request('estado_proceso')), fn (Builder $q) => $q->where('estado_proceso', request('estado_proceso')))
            ->when(filled(request('q')), function (Builder $q): void {
                $like = $q->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
                $texto = '%'.trim((string) request('q')).'%';

                $q->whereHas('persona', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                    ->where('nombre_completo', $like, $texto)->orWhere('ci', $like, $texto)
                    ->orWhere('grado_descripcion', $like, $texto)->orWhere('especialidad_descripcion', $like, $texto)));
            })
            ->orderByDesc('gestion')->orderBy('id');

        $porPagina = min((int) request('perPage', 0), 100);

        return AscensoResultadoResource::collection($porPagina > 0 ? $resultados->paginate($porPagina) : $resultados->get());
    }

    /**
     * Los grados que existen en el personal, para elegir el grado nuevo de quien asciende.
     *
     * @return array{data: array<int, array{id: int, descripcion: string}>}
     */
    public function grados(): array
    {
        abort_unless(request()->user()->can('convocatoria.index'), 403);

        return ['data' => PersonaAscenso::gradosConocidos()->map(fn (string $descripcion, int $id) => ['id' => $id, 'descripcion' => $descripcion])->values()->all()];
    }

    /**
     * Pasa a resultados a las personas proyectadas en la gestión que todavía no están. Las que ya tienen resultado no se tocan,
     * así que se puede repetir sin duplicar.
     */
    public function procesar(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('convocatoria.procesar'), 403);

        $datos = $request->validate(['gestion' => ['required', 'integer', 'min:2000', 'max:2100']], [], ['gestion' => 'gestión']);

        $proyecciones = ProyeccionAscenso::where('gestion', $datos['gestion'])->get();
        abort_if($proyecciones->isEmpty(), 404, 'No existen proyecciones para la gestión seleccionada.');

        $nuevos = DB::transaction(function () use ($datos, $proyecciones): int {
            $yaTienen = AscensoResultado::where('gestion', $datos['gestion'])->pluck('persona_id')->flip();
            $creados = 0;

            foreach ($proyecciones->unique('persona_id') as $proyeccion) {
                if ($yaTienen->has($proyeccion->persona_id)) {
                    continue;
                }

                AscensoResultado::create([
                    'persona_id' => $proyeccion->persona_id,
                    'gestion' => $datos['gestion'],
                    'estado_ascenso' => $proyeccion->estado,
                    'estado_proceso' => 'proceso',
                ]);
                $creados++;
            }

            return $creados;
        });

        return response()->json([
            'message' => $nuevos > 0 ? "Se agregaron {$nuevos} personas a la convocatoria." : 'Todas las personas de la proyección ya estaban en la convocatoria.',
            'nuevos' => $nuevos,
        ]);
    }

    /**
     * Registra el resultado final de la persona: ascendido, resagado, o vuelve a «proceso» para corregir (lo que borra el resultado).
     * La autorización se hace en ResultadoAscensoRequest, antes de validar.
     */
    public function resolver(ResultadoAscensoRequest $request, AscensoResultado $resultado): AscensoResultadoResource
    {
        $datos = $request->validated();
        $persona = $resultado->persona;
        $gradoAnterior = $persona?->grado_id;

        if (($datos['estado_proceso'] === 'ascendido') && $gradoAnterior !== null && (int) $datos['grado_nuevo_id'] === (int) $gradoAnterior) {
            throw ValidationException::withMessages(['grado_nuevo_id' => 'El grado nuevo debe ser distinto del grado actual de la persona.']);
        }

        $ascendido = $datos['estado_proceso'] === 'ascendido';

        $resultado->update([
            'estado_proceso' => $datos['estado_proceso'],
            'grado_anterior_id' => $ascendido ? $gradoAnterior : null,
            'grado_nuevo_id' => $ascendido ? $datos['grado_nuevo_id'] : null,
            'fecha_ascenso' => $ascendido ? $datos['fecha_ascenso'] : null,
            'motivo' => $datos['estado_proceso'] === 'resagado' ? $datos['motivo'] : null,
            'observacion' => $datos['estado_proceso'] === 'proceso' ? null : ($datos['observacion'] ?? null),
        ]);

        return new AscensoResultadoResource($resultado->load('persona'));
    }
}
