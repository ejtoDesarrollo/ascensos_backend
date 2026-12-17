<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Grado. El `id` es el `grado_id` de la API de personal (8 = CAP., 11 = SOF. MTRE.), por eso se asigna. `grad_cod` es el código
 * del personal (`codgra`), distinto del id. Un grado lo usan varios escalafones (`escalafon_grado`).
 */
class Grado extends Model
{
    protected $table = 'grados';

    protected $fillable = ['id', 'grad_cod', 'grad_descripcion', 'grad_abreviatura', 'grad_posicion', 'grad_estado', 'subescalafon_id'];

    protected function casts(): array
    {
        return ['grad_estado' => 'boolean', 'grad_posicion' => 'integer'];
    }

    public function escalafones(): BelongsToMany
    {
        return $this->belongsToMany(Escalafon::class, 'escalafon_grado');
    }

    public function subescalafon(): BelongsTo
    {
        return $this->belongsTo(Subescalafon::class);
    }
}
