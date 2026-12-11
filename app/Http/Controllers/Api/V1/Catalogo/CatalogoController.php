<?php

namespace App\Http\Controllers\Api\V1\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CatalogoRequest;
use App\Http\Resources\Api\V1\CatalogoResource;
use App\Models\Catalogo;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * CRUD común a todos los catálogos de config/catalogos.php. Cada ruta indica su catálogo en el parámetro por defecto
 * `catalogo` (ver routes/catalogos.php) y los permisos son los de la tabla: `<tabla>.index`, `<tabla>.create`, etc.
 */
class CatalogoController extends Controller
{
    #[QueryParameter('filter[nombre]', description: 'Filtra por nombre (coincidencia parcial).', required: false, type: 'string')]
    #[QueryParameter('filter[codigo]', description: 'Filtra por código (coincidencia parcial).', required: false, type: 'string')]
    #[QueryParameter('filter[activo]', description: 'Filtra por estado activo.', required: false, type: 'boolean')]
    #[QueryParameter('filter[id]', description: 'Uno o más ids separados por coma.', required: false, type: 'string', example: '1,2,3')]
    #[QueryParameter('sort', description: 'Campos separados por coma; prefijo `-` para descendente. Permitidos: `id`, `nombre`, `codigo`, `created_at`. Por defecto `nombre`.', required: false, type: 'string', example: 'nombre')]
    #[QueryParameter('perPage', description: 'Resultados por página (máx. 100). Si se omite, devuelve todos.', required: false, type: 'integer', example: 25)]
    public function index(Request $request): AnonymousResourceCollection
    {
        $modelo = $this->modelo($request);
        $this->authorize($this->permiso($modelo, 'index'));

        $registros = $modelo::query()
            ->included()
            ->filter()
            ->sort()
            ->when(! $request->filled('sort'), fn ($query) => $query->orderBy('nombre'))
            ->getOrPaginate();

        return CatalogoResource::collection($registros);
    }

    public function store(CatalogoRequest $request): CatalogoResource
    {
        $modelo = $this->modelo($request);
        $this->authorize($this->permiso($modelo, 'create'));

        return new CatalogoResource($modelo::query()->create($request->validated()));
    }

    public function show(Request $request, int $id): CatalogoResource
    {
        $modelo = $this->modelo($request);
        $this->authorize($this->permiso($modelo, 'show'));

        return new CatalogoResource($modelo::query()->findOrFail($id));
    }

    public function update(CatalogoRequest $request, int $id): CatalogoResource
    {
        $modelo = $this->modelo($request);
        $this->authorize($this->permiso($modelo, 'edit'));

        $registro = $modelo::query()->findOrFail($id);
        $registro->update($request->validated());

        return new CatalogoResource($registro);
    }

    public function destroy(Request $request, int $id): Response
    {
        $modelo = $this->modelo($request);
        $this->authorize($this->permiso($modelo, 'delete'));

        $registro = $modelo::query()->findOrFail($id);
        $this->impedirSiNoSePuedeEliminar($modelo, $registro);
        $registro->delete();

        return response()->noContent();
    }

    /**
     * Un catálogo marcado como no eliminable nunca se borra; los demás registros solo si nadie los usa.
     *
     * @param  class-string<Catalogo>  $modelo
     */
    private function impedirSiNoSePuedeEliminar(string $modelo, Catalogo $registro): void
    {
        if ($motivo = $modelo::motivoNoEliminable()) {
            abort(409, $motivo);
        }

        $usos = collect($modelo::usos())
            ->sum(fn (array $uso) => DB::table($uso[0])->where($uso[1], $registro->getKey())->whereNull('deleted_at')->count());

        if ($usos > 0) {
            abort(409, "No se puede eliminar «{$registro->nombre}»: lo usan {$usos} registros. Desactívelo para que deje de ofrecerse.");
        }
    }

    /**
     * @return class-string<Catalogo>
     */
    private function modelo(Request $request): string
    {
        return config('catalogos')[$request->route('catalogo')] ?? abort(404);
    }

    /**
     * @param  class-string<Catalogo>  $modelo
     */
    private function permiso(string $modelo, string $accion): string
    {
        return (new $modelo)->getTable().'.'.$accion;
    }
}
