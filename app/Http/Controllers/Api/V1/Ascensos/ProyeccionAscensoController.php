<?php

namespace App\Http\Controllers\Api\V1\Ascensos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ProyeccionAscensoRequest;
use App\Http\Resources\Api\V1\ProyeccionAscensoResource;
use App\Models\ProyeccionAscenso;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Proyección de ascensos: las personas que se proyectan para ascender en cada gestión y en qué estado van
 * (postulante, proceso o convocado).
 */
class ProyeccionAscensoController extends Controller
{
    #[QueryParameter('gestion', description: 'Solo las proyecciones de esta gestión.', required: false, type: 'integer', example: 2026)]
    #[QueryParameter('estado', description: '`postulante`, `proceso` o `convocado`.', required: false, type: 'string')]
    #[QueryParameter('q', description: 'Busca en nombre, CI, grado, especialidad e identificador de la persona.', required: false, type: 'string')]
    #[QueryParameter('trashed', description: '`with` incluye las eliminadas, `only` solo las eliminadas (exige poder eliminar proyecciones).', required: false, type: 'string')]
    #[QueryParameter('perPage', description: 'Resultados por página (máx. 100). Si se omite, devuelve todos.', required: false, type: 'integer', example: 25)]
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', ProyeccionAscenso::class);

        $conEliminadas = in_array(request('trashed'), ['with', 'only'], true);
        abort_if($conEliminadas && ! request()->user()->can('proyecciones.delete'), 403, 'No tiene permiso para ver las proyecciones eliminadas.');

        $proyecciones = ProyeccionAscenso::query()->with('persona')
            ->when(request('trashed') === 'with', fn (Builder $q) => $q->withTrashed())
            ->when(request('trashed') === 'only', fn (Builder $q) => $q->onlyTrashed())
            ->when(filled(request('gestion')), fn (Builder $q) => $q->where('gestion', (int) request('gestion')))
            ->when(filled(request('estado')), fn (Builder $q) => $q->where('estado', request('estado')))
            ->when(filled(request('q')), fn (Builder $q) => $q->buscar((string) request('q')))
            ->orderByDesc('gestion')->orderBy('id');

        $porPagina = min((int) request('perPage', 0), 100);

        return ProyeccionAscensoResource::collection($porPagina > 0 ? $proyecciones->paginate($porPagina) : $proyecciones->get());
    }

    /**
     * Las gestiones que tienen proyecciones, de la más reciente a la más antigua.
     *
     * @return array{data: array<int, int>}
     */
    public function gestiones(): array
    {
        $this->authorize('viewAny', ProyeccionAscenso::class);

        return ['data' => ProyeccionAscenso::query()->whereNotNull('gestion')->distinct()->orderByDesc('gestion')->pluck('gestion')->all()];
    }

    /**
     * La autorización se hace en ProyeccionAscensoRequest, antes de validar.
     */
    public function store(ProyeccionAscensoRequest $request): ProyeccionAscensoResource
    {
        $proyeccion = ProyeccionAscenso::create(array_filter($request->validated(), fn ($valor) => $valor !== null) + ['estado' => 'postulante']);

        return new ProyeccionAscensoResource($proyeccion->load('persona'));
    }

    public function show(ProyeccionAscenso $proyeccion): ProyeccionAscensoResource
    {
        $this->authorize('view', $proyeccion);

        return new ProyeccionAscensoResource($proyeccion->load('persona'));
    }

    /**
     * La autorización se hace en ProyeccionAscensoRequest, antes de validar.
     */
    public function update(ProyeccionAscensoRequest $request, ProyeccionAscenso $proyeccion): ProyeccionAscensoResource
    {
        $proyeccion->update(array_filter($request->validated(), fn ($valor) => $valor !== null));

        return new ProyeccionAscensoResource($proyeccion->load('persona'));
    }

    /**
     * Quita a la persona de la proyección (borrado lógico).
     */
    public function destroy(ProyeccionAscenso $proyeccion): Response
    {
        $this->authorize('delete', $proyeccion);

        $proyeccion->delete();

        return response()->noContent();
    }

    public function restore(ProyeccionAscenso $proyeccion): ProyeccionAscensoResource
    {
        $this->authorize('restore', $proyeccion);

        $proyeccion->restore();

        return new ProyeccionAscensoResource($proyeccion->load('persona'));
    }
}
