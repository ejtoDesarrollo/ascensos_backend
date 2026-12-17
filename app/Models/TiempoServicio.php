<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Años de servicio real y efectivo exigidos en un grado o nivel según un reglamento. `anios` nulo = según `condicion`. */
class TiempoServicio extends Model
{
    protected $table = 'tiempos_servicio';

    protected $fillable = ['reglamento_id', 'escalafon', 'escalafon_id', 'categoria', 'subescalafon_id', 'grado', 'grado_id', 'grado_abreviatura', 'anios', 'condicion', 'tabla', 'orden'];

    protected function casts(): array
    {
        return ['anios' => 'integer', 'orden' => 'integer'];
    }

    public function reglamento(): BelongsTo
    {
        return $this->belongsTo(Reglamento::class);
    }
}
