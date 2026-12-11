<?php

namespace App\Http\Controllers\Api\V1\Deudas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ControlDeudaRequest;
use App\Http\Requests\Api\V1\ControlDeudaUsuariosRequest;
use App\Http\Resources\Api\V1\ControlDeudaResource;
use App\Models\ControlDeuda;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Catálogo de controles de deuda (las instituciones que certifican). Quien administra el catálogo (`control_deudas.create/edit/delete`)
 * ve todos; un ADMIN_INSTITUCION solo ve, sin modificarlos, los controles asignados a él.
 */
class ControlDeudaController extends Controller
{
    #[QueryParameter('q', description: 'Busca en descripción, abreviatura, concepto y código.', required: false, type: 'string')]
    #[QueryParameter('ctrl_anio', description: 'Solo los controles de esta gestión.', required: false, type: 'integer', example: 2026)]
    #[QueryParameter('ctrl_estado', description: '`Activo` o `Inactivo`.', required: false, type: 'string')]
    #[QueryParameter('trashed', description: '`with` incluye los eliminados, `only` solo los eliminados (exige poder eliminar controles).', required: false, type: 'string')]
    #[QueryParameter('perPage', description: 'Resultados por página (máx. 100). Si se omite, devuelve todos.', required: false, type: 'integer', example: 25)]
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', ControlDeuda::class);

        $conEliminados = in_array(request('trashed'), ['with', 'only'], true);
        abort_if($conEliminados && ! request()->user()->can('control_deudas.delete'), 403, 'No tiene permiso para ver los controles eliminados.');

        $controles = ControlDeuda::query()
            ->when(request('trashed') === 'with', fn (Builder $q) => $q->withTrashed())
            ->when(request('trashed') === 'only', fn (Builder $q) => $q->onlyTrashed())
            ->visiblesPara(request()->user())
            ->when(filled(request('ctrl_anio')), fn (Builder $q) => $q->where('ctrl_anio', (int) request('ctrl_anio')))
            ->when(filled(request('ctrl_estado')), fn (Builder $q) => $q->where('ctrl_estado', request('ctrl_estado')))
            ->when(filled(request('q')), function (Builder $q): void {
                $like = $q->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
                $texto = '%'.trim((string) request('q')).'%';

                $q->where(fn (Builder $q) => $q->where('ctrl_descripcion', $like, $texto)->orWhere('ctrl_abreviatura', $like, $texto)
                    ->orWhere('ctrl_concepto', $like, $texto)->orWhereRaw('CAST(ctrl_cod AS TEXT) LIKE ?', [$texto]));
            })
            ->orderByDesc('ctrl_anio')->orderBy('ctrl_cod');

        $porPagina = min((int) request('perPage', 0), 100);

        return ControlDeudaResource::collection($porPagina > 0 ? $controles->paginate($porPagina) : $controles->get());
    }

    /**
     * La autorización se hace en ControlDeudaRequest, antes de validar.
     */
    public function store(ControlDeudaRequest $request): ControlDeudaResource
    {
        $control = ControlDeuda::create($request->validated() + ['ctrl_estado' => 'Activo']);

        return new ControlDeudaResource($control->refresh());
    }

    public function show(ControlDeuda $control_deuda): ControlDeudaResource
    {
        $this->authorize('view', $control_deuda);

        return new ControlDeudaResource($control_deuda->load('usuarios'));
    }

    /**
     * La autorización se hace en ControlDeudaRequest, antes de validar.
     */
    public function update(ControlDeudaRequest $request, ControlDeuda $control_deuda): ControlDeudaResource
    {
        $control_deuda->update($request->validated());

        return new ControlDeudaResource($control_deuda->load('usuarios'));
    }

    /**
     * Da de baja el control (borrado lógico): deja de aparecer, pero se conservan sus verificaciones.
     */
    public function destroy(ControlDeuda $control_deuda): Response
    {
        $this->authorize('delete', $control_deuda);

        $control_deuda->delete();

        return response()->noContent();
    }

    public function restore(ControlDeuda $control_deuda): ControlDeudaResource
    {
        $this->authorize('restore', $control_deuda);

        $control_deuda->restore();

        return new ControlDeudaResource($control_deuda);
    }

    /**
     * Reemplaza la lista de usuarios (rol admin_institucion) que atienden este control.
     */
    public function usuarios(ControlDeudaUsuariosRequest $request, ControlDeuda $control_deuda): ControlDeudaResource
    {
        $control_deuda->usuarios()->sync($request->validated('user_ids'));

        return new ControlDeudaResource($control_deuda->load('usuarios'));
    }
}
