<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use App\Models\Reglamento;
use App\Models\ReglamentoSeccion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

/**
 * Grupo «Reglamento» del menú: la consulta general, los requisitos y, por cada reglamento cargado, su estructura (libros o partes,
 * y debajo sus capítulos; los anexos van como enlaces). Cada enlace abre la pantalla de reglamentos en ese capítulo, con una consulta estable
 * (año, tipo, número y página) que no cambia si se vuelve a cargar el texto. Se puede repetir: rehace el contenido del grupo.
 * Un reglamento nuevo aparece en el menú al cargar su texto (`reglamentos:cargar-texto` llama a este seeder).
 */
class MenuReglamentoSeeder extends Seeder
{
    private const LARGO_MAXIMO = 90;

    public function run(): void
    {
        $grupo = MenuItem::withTrashed()->firstOrCreate(['label' => 'Reglamento', 'parent_id' => null], ['icon' => 'book', 'order' => 5, 'active' => true]);
        $grupo->restore();

        $this->borrarDescendientes($grupo);

        $orden = 0;
        $this->crear($grupo, 'Consulta y búsqueda', '/ascensos/reglamentos', ++$orden);
        $this->crear($grupo, 'Requisitos y tiempos de servicio', '/ascensos/requisitos', ++$orden);

        foreach (Reglamento::orderByDesc('regl_anio')->get() as $reglamento) {
            $this->menuDelReglamento($grupo, $reglamento, ++$orden);
        }

        $grupo->roles()->syncWithoutDetaching(
            Role::where('guard_name', 'api')->whereIn('name', ['SuperAdmin', 'administrador', 'jefe_ascensos'])->pluck('id')
        );
    }

    private function menuDelReglamento(MenuItem $grupo, Reglamento $reglamento, int $orden): void
    {
        $secciones = $reglamento->secciones()->get(['id', 'parent_id', 'tipo', 'numero', 'titulo', 'pagina_inicio', 'orden']);

        if ($secciones->isEmpty()) {
            return;
        }

        $hijosDe = $secciones->groupBy('parent_id');
        $raiz = $this->crear($grupo, "Reglamento {$reglamento->regl_anio}", null, $orden);
        $posicion = 0;

        foreach ($hijosDe->get('', collect()) as $nodo) {
            $capitulos = $this->descendientes($nodo, $hijosDe)->where('tipo', 'capitulo');

            if ($nodo->tipo === 'anexo' || $capitulos->isEmpty()) {
                $this->crear($raiz, $this->nombre($nodo), $this->url($reglamento, $nodo), ++$posicion);

                continue;
            }

            $libro = $this->crear($raiz, $this->nombre($nodo), null, ++$posicion);
            $numero = 0;

            foreach ($capitulos as $capitulo) {
                $titulo = $this->ancestro($capitulo, 'titulo', $secciones);
                $etiqueta = ($titulo ? 'Tít. '.$titulo->numero.' · ' : '').'Cap. '.$this->minusculas((string) $capitulo->numero, true)
                    .($capitulo->titulo ? ' — '.$this->minusculas($capitulo->titulo) : '');

                $this->crear($libro, $etiqueta, $this->url($reglamento, $capitulo), ++$numero);
            }
        }
    }

    /** @return Collection<int, ReglamentoSeccion> */
    private function descendientes(ReglamentoSeccion $nodo, Collection $hijosDe): Collection
    {
        $resultado = collect();

        foreach ($hijosDe->get($nodo->id, collect()) as $hijo) {
            $resultado->push($hijo);
            $resultado = $resultado->merge($this->descendientes($hijo, $hijosDe));
        }

        return $resultado;
    }

    private function ancestro(ReglamentoSeccion $nodo, string $tipo, Collection $secciones): ?ReglamentoSeccion
    {
        $actual = $nodo;

        while ($actual->parent_id) {
            $actual = $secciones->firstWhere('id', $actual->parent_id);

            if (! $actual) {
                return null;
            }

            if ($actual->tipo === $tipo) {
                return $actual;
            }
        }

        return null;
    }

    private function url(Reglamento $reglamento, ReglamentoSeccion $nodo): string
    {
        return '/ascensos/reglamentos?'.http_build_query(['anio' => $reglamento->regl_anio, 'tipo' => $nodo->tipo, 'numero' => $nodo->numero, 'pagina' => $nodo->pagina_inicio]);
    }

    /** «Libro I — Generalidades», «Anexo C — Evaluación física militar», «Primera parte». */
    private function nombre(ReglamentoSeccion $nodo): string
    {
        $tipo = ['parte' => 'parte', 'libro' => 'Libro', 'anexo' => 'Anexo', 'apendice' => 'Apéndice', 'titulo' => 'Título', 'capitulo' => 'Capítulo'][$nodo->tipo] ?? $nodo->tipo;

        $texto = $nodo->tipo === 'parte'
            ? $this->minusculas((string) $nodo->numero, true).' parte'
            : $tipo.' '.$nodo->numero;

        return $nodo->titulo ? $this->recortar($texto.' — '.$this->minusculas($nodo->titulo)) : $texto;
    }

    /** «BASES LEGALES» → «Bases legales»; con `$numero`, los números romanos se dejan tal cual. */
    private function minusculas(string $texto, bool $numero = false): string
    {
        if ($numero && preg_match('/^[IVXLC]+$/', $texto)) {
            return $texto;
        }

        $texto = mb_strtolower(trim($texto));

        return $this->recortar(mb_strtoupper(mb_substr($texto, 0, 1)).mb_substr($texto, 1));
    }

    private function recortar(string $texto): string
    {
        return mb_strlen($texto) > self::LARGO_MAXIMO ? rtrim(mb_substr($texto, 0, self::LARGO_MAXIMO - 1)).'…' : $texto;
    }

    private function crear(MenuItem $padre, string $etiqueta, ?string $url, int $orden): MenuItem
    {
        return MenuItem::create(['label' => $this->recortar($etiqueta), 'url' => $url, 'order' => $orden, 'active' => true, 'parent_id' => $padre->id]);
    }

    private function borrarDescendientes(MenuItem $padre): void
    {
        foreach (MenuItem::withTrashed()->where('parent_id', $padre->id)->get() as $hijo) {
            $this->borrarDescendientes($hijo);
            $hijo->roles()->detach();
            $hijo->forceDelete();
        }
    }
}
