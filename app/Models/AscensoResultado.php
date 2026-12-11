<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Resultado del proceso de ascenso de una persona en una gestión. Nace al procesar la proyección de esa gestión.
 * `estado_proceso` avanza de `proceso` (pendiente) a `ascendido` o `resagado`.
 */
class AscensoResultado extends Model
{
    use SoftDeletes;

    public const ESTADOS_DE_PROCESO = ['proceso', 'ascendido', 'resagado'];

    /** Por qué una persona queda resagada (la columna `motivo` admite 15 caracteres). */
    public const MOTIVOS_DE_RESAGO = ['requisitos', 'deudas', 'disciplina', 'salud', 'otro'];

    protected $table = 'ascenso_resultados';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['persona_id' => 'integer', 'gestion' => 'integer', 'grado_anterior_id' => 'integer', 'grado_nuevo_id' => 'integer', 'fecha_ascenso' => 'date'];
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(PersonaAscenso::class, 'persona_id', 'persona_id');
    }
}
