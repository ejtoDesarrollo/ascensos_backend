<?php

namespace App\Http\Controllers\Api\V1\Ascensos;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ReglamentoResource;
use App\Http\Resources\Api\V1\ReglamentoSeccionResource;
use App\Models\Reglamento;
use App\Models\ReglamentoSeccion;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Consulta de los reglamentos de ascenso: la lista de versiones, su estructura (título, capítulo, artículo, anexo) y el texto
 * de cada artículo. Solo lectura: el texto se carga con el comando `reglamentos:cargar-texto`.
 */
class ReglamentoController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        abort_unless(request()->user()->can('reglamentos.index'), 403);

        $reglamentos = Reglamento::query()
            ->withCount(['paginas', 'secciones as articulos_count' => fn (Builder $q) => $q->where('tipo', 'articulo')])
            ->orderByDesc('regl_anio')->get();

        return ReglamentoResource::collection($reglamentos);
    }

    /**
     * El árbol del reglamento en lista plana (sin el texto): cada nodo dice quién es su padre y en qué página empieza.
     */
    public function estructura(Reglamento $reglamento): AnonymousResourceCollection
    {
        abort_unless(request()->user()->can('reglamentos.show'), 403);

        return ReglamentoSeccionResource::collection(
            $reglamento->secciones()->select(['id', 'reglamento_id', 'parent_id', 'tipo', 'numero', 'titulo', 'pagina_inicio', 'pagina_fin', 'orden'])->get()
        );
    }

    /** Una sección con su texto completo. */
    public function seccion(Reglamento $reglamento, int $seccion): ReglamentoSeccionResource
    {
        abort_unless(request()->user()->can('reglamentos.show'), 403);

        return new ReglamentoSeccionResource($reglamento->secciones()->with('padre:id,tipo,numero,titulo')->findOrFail($seccion));
    }

    /**
     * Una sección con todo lo que contiene (títulos, capítulos y artículos con su texto), en el orden del reglamento.
     * Sirve para leer un capítulo o un anexo completo.
     */
    public function contenido(Reglamento $reglamento, int $seccion): AnonymousResourceCollection
    {
        abort_unless(request()->user()->can('reglamentos.show'), 403);

        $todas = $reglamento->secciones()->get(['id', 'parent_id']);
        abort_unless($todas->contains('id', $seccion), 404);

        $ids = [$seccion];
        $pendientes = [$seccion];

        while ($pendientes) {
            $pendientes = $todas->whereIn('parent_id', $pendientes)->pluck('id')->all();
            $ids = array_merge($ids, $pendientes);
        }

        return ReglamentoSeccionResource::collection($reglamento->secciones()->whereIn('id', $ids)->get());
    }

    /**
     * Busca un texto en los títulos y en el contenido de las secciones. Devuelve hasta 50 coincidencias con un fragmento.
     */
    #[QueryParameter('q', description: 'Texto a buscar (mínimo 3 letras).', required: true, type: 'string')]
    public function buscar(Reglamento $reglamento): AnonymousResourceCollection
    {
        abort_unless(request()->user()->can('reglamentos.show'), 403);

        $texto = trim((string) request('q'));
        abort_if(mb_strlen($texto) < 3, 422, 'Escriba al menos 3 letras para buscar.');

        $like = $reglamento->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
        $patron = '%'.addcslashes($texto, '%_\\').'%';

        $secciones = $reglamento->secciones()
            ->where(fn (Builder $q) => $q->where('texto', $like, $patron)->orWhere('titulo', $like, $patron))
            ->limit(50)->get()
            ->each(fn (ReglamentoSeccion $s) => $s->setAttribute('fragmento', $this->fragmento((string) $s->texto, $texto)))
            ->each(fn (ReglamentoSeccion $s) => $s->offsetUnset('texto'));

        return ReglamentoSeccionResource::collection($secciones);
    }

    /** El trozo de texto que rodea la primera coincidencia. */
    private function fragmento(string $texto, string $buscado): ?string
    {
        $posicion = mb_stripos($texto, $buscado);

        if ($posicion === false) {
            return null;
        }

        $inicio = max(0, $posicion - 60);
        $trozo = mb_substr($texto, $inicio, mb_strlen($buscado) + 120);

        return ($inicio > 0 ? '…' : '').preg_replace('/\s+/u', ' ', trim($trozo)).'…';
    }
}
