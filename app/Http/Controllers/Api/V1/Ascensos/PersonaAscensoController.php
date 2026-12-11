<?php

namespace App\Http\Controllers\Api\V1\Ascensos;

use App\Http\Controllers\Controller;
use App\Models\PersonaAscenso;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Buscador del personal de ascensos (solo lectura), para elegir a quién proyectar.
 */
class PersonaAscensoController extends Controller
{
    #[QueryParameter('q', description: 'Busca en nombre, CI, grado, especialidad e identificador.', required: false, type: 'string')]
    #[QueryParameter('perPage', description: 'Resultados por página (máx. 50, por defecto 15).', required: false, type: 'integer', example: 15)]
    public function index(): AnonymousResourceCollection
    {
        abort_unless(request()->user()->can('personas_ascenso.index'), 403);

        $like = PersonaAscenso::query()->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
        $texto = '%'.trim((string) request('q')).'%';

        $personas = PersonaAscenso::query()
            ->when(filled(request('q')), fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('nombre_completo', $like, $texto)->orWhere('ci', $like, $texto)->orWhere('grado_descripcion', $like, $texto)
                ->orWhere('especialidad_descripcion', $like, $texto)->orWhereRaw('CAST(persona_id AS TEXT) LIKE ?', [$texto])))
            ->orderBy('grado_id')->orderBy('apellido_paterno')->orderBy('apellido_materno')->orderBy('nombres')
            ->select(['persona_id', 'nombre_completo', 'ci', 'grado_descripcion', 'arma_descripcion', 'especialidad_descripcion'])
            ->paginate(max(1, min((int) request('perPage', 15), 50)));

        return JsonResource::collection($personas);
    }
}
