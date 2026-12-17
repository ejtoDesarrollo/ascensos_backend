<?php

namespace App\Http\Controllers\Api\V1\Ascensos;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\RequisitoReglamentoResource;
use App\Http\Resources\Api\V1\TiempoServicioResource;
use App\Models\Escalafon;
use App\Models\Grado;
use App\Models\Reglamento;
use App\Services\RequisitosDeUnGrado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Consulta de los requisitos y los tiempos de servicio cargados desde un reglamento. Solo lectura: se cargan con los seeders del reglamento.
 */
class RequisitoReglamentoController extends Controller
{
    /**
     * Todos los requisitos del reglamento (básicos, de ascenso y específicos), con el artículo del que salen.
     * Se devuelven completos para que la pantalla los filtre sin volver a consultar.
     */
    public function index(Reglamento $reglamento): AnonymousResourceCollection
    {
        abort_unless(request()->user()->can('reglamentos.show'), 403);

        return RequisitoReglamentoResource::collection(
            $reglamento->requisitos()->with('seccion:id,numero,pagina_inicio')->get()
        );
    }

    /** Los años de servicio exigidos en cada grado o nivel. */
    public function tiempos(Reglamento $reglamento): AnonymousResourceCollection
    {
        abort_unless(request()->user()->can('reglamentos.show'), 403);

        return TiempoServicioResource::collection($reglamento->tiempos);
    }

    /**
     * Lo que el reglamento le exige a quien está en un grado de un escalafón para ascender: tiempo de servicio en su grado, requisitos
     * generales y los específicos de su escalafón desde ese grado. Músicos se consulta con las reglas de Suboficiales y Sargentos de Armas.
     */
    public function porGrado(Request $request, Reglamento $reglamento, RequisitosDeUnGrado $consulta): JsonResponse
    {
        abort_unless($request->user()->can('reglamentos.show'), 403);

        $datos = $request->validate([
            'escalafon_id' => ['required', 'integer', 'exists:escalafones,id'],
            'grado_id' => ['required', 'integer', 'exists:grados,id'],
        ]);

        $escalafon = Escalafon::findOrFail($datos['escalafon_id']);
        $grado = Grado::findOrFail($datos['grado_id']);

        try {
            $resultado = $consulta->para($reglamento, $escalafon, $grado);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['grado_id' => $e->getMessage()]);
        }

        $deReglas = $resultado['escalafon_de_reglas'];
        $resumen = fn (?Grado $g) => $g ? ['id' => $g->id, 'nombre' => $g->grad_descripcion, 'abreviatura' => $g->grad_abreviatura] : null;

        return response()->json(['data' => [
            'escalafon' => ['id' => $escalafon->id, 'nombre' => $escalafon->elon_nombre, 'abreviatura' => $escalafon->elon_abreviatura],
            'reglas_de' => $deReglas->is($escalafon) ? null : ['id' => $deReglas->id, 'nombre' => $deReglas->elon_nombre, 'abreviatura' => $deReglas->elon_abreviatura],
            'grado' => $resumen($grado),
            'grado_destino' => $resumen($resultado['grado_destino']),
            'tiempo' => $resultado['tiempo'] ? TiempoServicioResource::make($resultado['tiempo'])->resolve($request) : null,
            'requisitos' => RequisitoReglamentoResource::collection($resultado['requisitos'])->resolve($request),
        ]]);
    }
}
