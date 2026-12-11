<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Persona que se proyecta para ascender en una gestión. El estado sigue el avance: postulante → proceso → convocado.
 * `gestion` puede faltar en filas importadas de la base original (se copiaron tal cual).
 */
class ProyeccionAscenso extends Model
{
    use SoftDeletes;

    public const ESTADOS = ['postulante', 'proceso', 'convocado'];

    protected $table = 'proyeccion_ascenso';

    protected $fillable = ['persona_id', 'gestion', 'estado'];

    protected function casts(): array
    {
        return ['persona_id' => 'integer', 'gestion' => 'integer'];
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(PersonaAscenso::class, 'persona_id', 'persona_id');
    }

    /** Busca por nombre, CI, grado, especialidad o identificador de la persona. */
    public function scopeBuscar(Builder $consulta, string $texto): Builder
    {
        $like = $consulta->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
        $texto = '%'.trim($texto).'%';

        return $consulta->whereHas('persona', fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->where('nombre_completo', $like, $texto)->orWhere('ci', $like, $texto)->orWhere('grado_descripcion', $like, $texto)
            ->orWhere('especialidad_descripcion', $like, $texto)->orWhereRaw('CAST(persona_id AS TEXT) LIKE ?', [$texto])));
    }
}
