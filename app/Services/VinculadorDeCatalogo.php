<?php

namespace App\Services;

use App\Models\Grado;
use App\Models\Reglamento;
use App\Models\RequisitoReglamento;
use App\Models\Subescalafon;
use App\Models\TiempoServicio;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Llena los identificadores de catálogo (escalafón, subescalafón, grados) de las reglas y tiempos de un reglamento a partir de sus
 * nombres, que quedan tal cual. No adivina: lo que no tiene correspondencia exacta queda nulo y se devuelve en la lista.
 * Una regla sin escalafón (requisitos básicos y de ascenso) aplica a todos: queda sin identificadores y no es un faltante.
 */
class VinculadorDeCatalogo
{
    /** Rama del texto del reglamento => escalafones con reglas propias (Músicos usa las de Suboficiales y Sargentos de Armas). */
    private const RAMAS = ['armas' => [2, 3], 'servicios' => [6, 7], 'civil' => [8]];

    /** @var array<string, int> nombre del grado en el reglamento => id */
    private array $grados = [];

    /** @var array<int, list<int>> id del grado => escalafones que lo tienen */
    private array $escalafonesDelGrado = [];

    /** @var array<string, int> nombre del subescalafón => id */
    private array $subescalafones = [];

    /** @var list<string> */
    private array $faltantes = [];

    /**
     * @return array{requisitos: int, tiempos: int, faltantes: list<string>}
     */
    public function vincular(Reglamento $reglamento): array
    {
        if ($reglamento->estaCerrado()) {
            throw new InvalidArgumentException("El reglamento {$reglamento->regl_anio} está cerrado (histórico): no se modifica.");
        }

        $this->grados = Grado::pluck('id', 'grad_descripcion')->all();
        $this->escalafonesDelGrado = DB::table('escalafon_grado')->get()->groupBy('grado_id')
            ->map(fn ($filas) => $filas->pluck('escalafon_id')->map(fn ($id) => (int) $id)->all())->all();
        $this->subescalafones = Subescalafon::pluck('id', 'selon_nombre')->all();
        $this->faltantes = [];

        return DB::transaction(fn () => [
            'requisitos' => $reglamento->requisitos()->get()->each(fn (RequisitoReglamento $r) => $this->vincularRequisito($r))->count(),
            'tiempos' => $reglamento->tiempos()->get()->each(fn (TiempoServicio $t) => $this->vincularTiempo($t))->count(),
            'faltantes' => $this->faltantes,
        ]);
    }

    private function vincularRequisito(RequisitoReglamento $requisito): void
    {
        $donde = "requisito {$requisito->clave}";
        $origen = $this->grado($requisito->grado_origen, $donde);
        $destino = $this->grado($requisito->grado_destino, $donde);

        $requisito->update([
            'escalafon_id' => $this->escalafon($requisito->escalafon, $destino ?? $origen, $donde),
            'subescalafon_id' => $this->subescalafon($requisito->categoria, $requisito->escalafon),
            'grado_origen_id' => $origen,
            'grado_destino_id' => $destino,
        ]);
    }

    private function vincularTiempo(TiempoServicio $tiempo): void
    {
        $donde = "tiempo de servicio {$tiempo->tabla} {$tiempo->grado}";
        $grado = $this->grado($tiempo->grado, $donde);

        $tiempo->update([
            'escalafon_id' => $this->escalafon($tiempo->escalafon, $grado, $donde),
            'subescalafon_id' => $this->subescalafon($tiempo->categoria, $tiempo->escalafon),
            'grado_id' => $grado,
        ]);
    }

    private function grado(?string $nombre, string $donde): ?int
    {
        if ($nombre === null) {
            return null;
        }

        return $this->grados[$nombre] ?? $this->faltante("{$donde}: el grado «{$nombre}» no está en el catálogo");
    }

    /** El escalafón de la rama que tiene ese grado; sin grado, solo si la rama tiene un único escalafón (civil). */
    private function escalafon(?string $rama, ?int $grado, string $donde): ?int
    {
        if ($rama === null) {
            return null;
        }

        if (! isset(self::RAMAS[$rama])) {
            return $this->faltante("{$donde}: el escalafón «{$rama}» no tiene correspondencia");
        }

        $candidatos = $grado === null ? self::RAMAS[$rama] : array_values(array_intersect(self::RAMAS[$rama], $this->escalafonesDelGrado[$grado] ?? []));

        return count($candidatos) === 1 ? $candidatos[0] : $this->faltante("{$donde}: no se sabe a qué escalafón de «{$rama}» corresponde");
    }

    /** Solo el Escalafón Civil tiene subescalafones; en los demás la categoría (Oficiales Superiores...) no es un subescalafón. */
    private function subescalafon(?string $categoria, ?string $rama): ?int
    {
        if ($rama !== 'civil' || $categoria === null) {
            return null;
        }

        return $this->subescalafones[$categoria] ?? $this->faltante("subescalafón «{$categoria}» no está en el catálogo");
    }

    private function faltante(string $detalle): null
    {
        $this->faltantes[] = $detalle;

        return null;
    }
}
