<?php

namespace App\Services;

use App\Models\Escalafon;
use App\Models\Grado;
use App\Models\Reglamento;
use App\Models\RequisitoReglamento;
use App\Models\TiempoServicio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Qué le exige un reglamento a quien está en un grado de un escalafón para ascender: el tiempo de servicio en su grado, los requisitos
 * generales (sin escalafón: básicos y de ascenso) y los específicos de su escalafón para ascender desde ese grado.
 * - Un escalafón que usa las reglas de otro (Músicos → Suboficiales y Sargentos de Armas) se consulta con las de ese otro.
 * - Los civiles no ascienden de un grado a otro por reglas propias: sus específicos van por subescalafón (Profesional, Técnico...).
 * - Las reglas de ingreso (sin grado de origen: Subteniente, Sargento Inicial) no se exigen a quien ya tiene un grado.
 */
class RequisitosDeUnGrado
{
    /**
     * @return array{escalafon_de_reglas: Escalafon, tiempo: ?TiempoServicio, grado_destino: ?Grado, requisitos: Collection<int, RequisitoReglamento>}
     */
    public function para(Reglamento $reglamento, Escalafon $escalafon, Grado $grado): array
    {
        if (! $escalafon->grados()->whereKey($grado->id)->exists()) {
            throw new InvalidArgumentException("El grado {$grado->grad_abreviatura} no pertenece al escalafón {$escalafon->elon_abreviatura}.");
        }

        $deReglas = $escalafon->reglas_escalafon_id ? $escalafon->reglasDe : $escalafon;

        $requisitos = $reglamento->requisitos()->with('seccion:id,numero,pagina_inicio')
            ->where(fn (Builder $q) => $q->whereNull('escalafon_id')->orWhere(fn (Builder $q) => $this->especificos($q, $deReglas, $grado)))
            ->orderByRaw("case tipo when 'basico' then 1 when 'ascenso' then 2 else 3 end")->orderBy('id')
            ->get();

        return [
            'escalafon_de_reglas' => $deReglas,
            'tiempo' => $reglamento->tiempos()->where('escalafon_id', $deReglas->id)->where('grado_id', $grado->id)->first(),
            'grado_destino' => Grado::find($requisitos->whereNotNull('grado_destino_id')->first()?->grado_destino_id),
            'requisitos' => $requisitos,
        ];
    }

    private function especificos(Builder $consulta, Escalafon $escalafon, Grado $grado): void
    {
        $consulta->where('escalafon_id', $escalafon->id);

        if ($grado->subescalafon_id) {
            $consulta->where(fn (Builder $q) => $q->whereNull('subescalafon_id')->orWhere('subescalafon_id', $grado->subescalafon_id));
        } else {
            $consulta->where('grado_origen_id', $grado->id);
        }
    }
}
