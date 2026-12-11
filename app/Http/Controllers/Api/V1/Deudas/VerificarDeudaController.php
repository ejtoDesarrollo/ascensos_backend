<?php

namespace App\Http\Controllers\Api\V1\Deudas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\GuardarVerificacionesRequest;
use App\Http\Resources\Api\V1\VerificarDeudaResource;
use App\Models\ControlDeuda;
use App\Models\PersonaAscenso;
use App\Models\VerificarDeuda;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Verificación de deudas de una persona por gestión: para cada control que el usuario atiende se marca «Sin Observaciones» o
 * «Con Observaciones» (con observación y, si se quiere, un PDF de respaldo). Guardar es idempotente: repite sin duplicar.
 */
class VerificarDeudaController extends Controller
{
    #[QueryParameter('persona_id', description: 'Persona (id de la API de personal) cuyas verificaciones se muestran.', required: true, type: 'integer')]
    #[QueryParameter('ver_anio', description: 'Gestión. Por defecto, el año actual.', required: false, type: 'integer', example: 2026)]
    /**
     * Los controles de la gestión que el usuario atiende, cada uno con la verificación de la persona (o «Sin Observaciones» si aún no hay).
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', VerificarDeuda::class);

        $datos = $request->validate(['persona_id' => ['required', 'integer'], 'ver_anio' => ['nullable', 'integer', 'min:2000', 'max:2100']]);
        $anio = (int) ($datos['ver_anio'] ?? now()->year);
        abort_unless(PersonaAscenso::where('persona_id', $datos['persona_id'])->exists(), 404, 'La persona indicada no existe.');

        $controles = ControlDeuda::query()->activos()->deLaGestion($anio)->visiblesPara($request->user())->orderBy('ctrl_cod')->get();
        $verificaciones = VerificarDeuda::where('persona_id', $datos['persona_id'])->where('ver_anio', $anio)
            ->whereIn('ctrl_id', $controles->pluck('ctrl_id'))->get()->keyBy('ctrl_id');

        return response()->json(['data' => $controles->map(function (ControlDeuda $control) use ($verificaciones, $anio): array {
            $verificacion = $verificaciones->get($control->ctrl_id);

            return [
                'ctrl_id' => $control->ctrl_id,
                'ctrl_cod' => $control->ctrl_cod,
                'ctrl_descripcion' => $control->ctrl_descripcion,
                'ctrl_abreviatura' => $control->ctrl_abreviatura,
                'ctrl_concepto' => $control->ctrl_concepto,
                'ver_id' => $verificacion?->ver_id,
                'ver_anio' => $anio,
                'ver_estado' => $verificacion?->ver_estado ?? VerificarDeuda::SIN_OBSERVACIONES,
                'ver_observacion' => $verificacion?->ver_observacion,
                'tiene_documento' => $verificacion?->ver_documento !== null,
                'ver_fecha' => $verificacion?->ver_fecha,
            ];
        })->values()]);
    }

    /**
     * Guarda (crea o actualiza) las verificaciones de una persona en una gestión, todas o ninguna. La autorización por permiso se hace en
     * GuardarVerificacionesRequest; el acceso a cada control se comprueba aquí.
     */
    public function store(GuardarVerificacionesRequest $request): JsonResponse
    {
        $anio = (int) $request->validated('ver_anio');
        $personaId = (int) $request->validated('persona_id');
        $guardadas = [];
        $archivosNuevos = [];
        $archivosReemplazados = [];

        try {
            DB::transaction(function () use ($request, $anio, $personaId, &$guardadas, &$archivosNuevos, &$archivosReemplazados): void {
                foreach ($request->validated('verificaciones') as $indice => $item) {
                    $ctrlId = (int) $item['ctrl_id'];
                    abort_unless(ControlDeuda::puedeVerificar($request->user(), $ctrlId), 403, "No tiene permiso para trabajar con el control {$ctrlId}.");

                    if (! ControlDeuda::query()->deLaGestion($anio)->whereKey($ctrlId)->exists()) {
                        throw ValidationException::withMessages(["verificaciones.{$indice}.ctrl_id" => "El control {$ctrlId} no corresponde a la gestión {$anio}."]);
                    }

                    $estado = $item['ver_estado'] ?? VerificarDeuda::SIN_OBSERVACIONES;
                    $conObservaciones = $estado === VerificarDeuda::CON_OBSERVACIONES;
                    $verificacion = VerificarDeuda::withTrashed()->firstOrNew(['persona_id' => $personaId, 'ctrl_id' => $ctrlId, 'ver_anio' => $anio]);
                    $documentoAnterior = $verificacion->ver_documento;

                    $verificacion->ver_estado = $estado;
                    $verificacion->ver_observacion = $conObservaciones ? ($item['ver_observacion'] ?? null) : null;
                    $verificacion->ver_usuario = $request->user()->id;
                    $verificacion->ver_fecha = now();

                    if ($conObservaciones && $request->hasFile("documento_{$ctrlId}")) {
                        $verificacion->ver_documento = $request->file("documento_{$ctrlId}")
                            ->storeAs(VerificarDeuda::CARPETA, "persona_{$personaId}_control_{$ctrlId}_{$anio}_".Str::uuid().'.pdf', VerificarDeuda::DISCO);
                        $archivosNuevos[] = $verificacion->ver_documento;
                    } elseif (! $conObservaciones) {
                        $verificacion->ver_documento = null;
                    }

                    $verificacion->deleted_at = null;
                    $verificacion->save();

                    if ($documentoAnterior && $documentoAnterior !== $verificacion->ver_documento) {
                        $archivosReemplazados[] = $documentoAnterior;
                    }

                    $guardadas[] = $verificacion;
                }
            });
        } catch (\Throwable $error) {
            Storage::disk(VerificarDeuda::DISCO)->delete($archivosNuevos);

            throw $error;
        }

        // Los PDF reemplazados se borran solo cuando todo se guardó.
        Storage::disk(VerificarDeuda::DISCO)->delete($archivosReemplazados);

        return response()->json([
            'message' => 'Verificación de deudas guardada correctamente.',
            'data' => VerificarDeudaResource::collection(collect($guardadas)->each->load('control')),
        ]);
    }

    public function show(VerificarDeuda $verificar_deuda): VerificarDeudaResource
    {
        $this->authorize('view', $verificar_deuda);

        return new VerificarDeudaResource($verificar_deuda->load(['control', 'persona']));
    }

    /**
     * Elimina la verificación (borrado lógico); se puede restaurar.
     */
    public function destroy(VerificarDeuda $verificar_deuda): Response
    {
        $this->authorize('delete', $verificar_deuda);

        $verificar_deuda->delete();

        return response()->noContent();
    }

    /**
     * Las verificaciones eliminadas de los controles que el usuario atiende.
     */
    public function eliminadas(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', VerificarDeuda::class);

        $permitidos = ControlDeuda::query()->withTrashed()->visiblesPara($request->user())->pluck('ctrl_id');

        return VerificarDeudaResource::collection(
            VerificarDeuda::onlyTrashed()->whereIn('ctrl_id', $permitidos)->with(['control', 'persona'])->latest('deleted_at')->get()
        );
    }

    public function restore(VerificarDeuda $verificar_deuda): VerificarDeudaResource
    {
        $this->authorize('restore', $verificar_deuda);

        $verificar_deuda->restore();

        return new VerificarDeudaResource($verificar_deuda->load('control'));
    }

    /**
     * Descarga el PDF de respaldo (quien atiende el control, o el militar dueño de la verificación).
     */
    public function documento(VerificarDeuda $verificar_deuda): StreamedResponse
    {
        $this->authorize('descargarDocumento', $verificar_deuda);

        abort_unless($verificar_deuda->ver_documento && Storage::disk(VerificarDeuda::DISCO)->exists($verificar_deuda->ver_documento), 404, 'La verificación no tiene documento.');

        return Storage::disk(VerificarDeuda::DISCO)->download($verificar_deuda->ver_documento, "deuda_{$verificar_deuda->ver_id}.pdf", ['Content-Type' => 'application/pdf']);
    }
}
