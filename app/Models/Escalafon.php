<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Escalafón del personal. El `id` es el de la API de personal (2 Oficiales de Armas ... 8 Empleados civiles), por eso se asigna.
 * `reglas_escalafon_id`: escalafón cuyas reglas de ascenso se aplican (Músicos usa las de Suboficiales y Sargentos de Armas).
 */
class Escalafon extends Model
{
    protected $table = 'escalafones';

    protected $fillable = ['id', 'elon_cod', 'elon_nombre', 'elon_abreviatura', 'elon_estado', 'reglas_escalafon_id'];

    protected function casts(): array
    {
        return ['elon_estado' => 'boolean'];
    }

    public function grados(): BelongsToMany
    {
        return $this->belongsToMany(Grado::class, 'escalafon_grado');
    }

    public function subescalafones(): HasMany
    {
        return $this->hasMany(Subescalafon::class);
    }

    public function reglasDe(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reglas_escalafon_id');
    }

    /** El escalafón cuyas reglas se aplican a este: el propio si no usa las de otro. */
    public function escalafonDeReglas(): int
    {
        return $this->reglas_escalafon_id ?? $this->id;
    }
}
