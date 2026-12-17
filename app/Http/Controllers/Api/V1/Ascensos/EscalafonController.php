<?php

namespace App\Http\Controllers\Api\V1\Ascensos;

use App\Http\Controllers\Controller;
use App\Models\Escalafon;
use App\Models\Grado;
use Illuminate\Http\JsonResponse;

/** Catálogo de escalafones con sus grados (ids de la API de personal), para elegir a quién se consulta. Solo lectura. */
class EscalafonController extends Controller
{
    public function index(): JsonResponse
    {
        abort_unless(request()->user()->can('reglamentos.index'), 403);

        return response()->json(['data' => Escalafon::with(['grados' => fn ($q) => $q->orderBy('grados.id')])->orderBy('id')->get()->map(fn (Escalafon $e) => [
            'id' => $e->id,
            'nombre' => $e->elon_nombre,
            'abreviatura' => $e->elon_abreviatura,
            'reglas_escalafon_id' => $e->reglas_escalafon_id,
            'grados' => $e->grados->map(fn (Grado $g) => ['id' => $g->id, 'nombre' => $g->grad_descripcion, 'abreviatura' => $g->grad_abreviatura])->values(),
        ])]);
    }
}
