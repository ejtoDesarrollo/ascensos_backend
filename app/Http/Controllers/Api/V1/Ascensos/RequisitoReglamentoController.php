<?php

namespace App\Http\Controllers\Api\V1\Ascensos;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\RequisitoReglamentoResource;
use App\Http\Resources\Api\V1\TiempoServicioResource;
use App\Models\Reglamento;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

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
}
