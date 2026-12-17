<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un requisito de ascenso de un reglamento. `validacion` dice cómo se comprueba: `documento` (certificado que se presenta),
 * `automatica` (el sistema lo calcula con sus datos) o `condicion` (regla que se aplica al postular).
 */
class RequisitoReglamento extends Model
{
    public const TIPOS = ['basico', 'ascenso', 'especifico'];

    public const VALIDACIONES = ['documento', 'automatica', 'condicion'];

    protected $table = 'requisitos_reglamento';

    protected $fillable = [
        'reglamento_id', 'seccion_id', 'tipo', 'escalafon', 'escalafon_id', 'categoria', 'subescalafon_id', 'grado_origen', 'grado_origen_id', 'grado_destino', 'grado_destino_id', 'area', 'parametros', 'clave', 'codigo', 'orden', 'descripcion', 'documento', 'emisor', 'validacion', 'vigencia_dias', 'aplica_a', 'nota',
    ];

    protected function casts(): array
    {
        return ['orden' => 'integer', 'vigencia_dias' => 'integer', 'parametros' => 'array'];
    }

    public function reglamento(): BelongsTo
    {
        return $this->belongsTo(Reglamento::class);
    }

    public function seccion(): BelongsTo
    {
        return $this->belongsTo(ReglamentoSeccion::class, 'seccion_id');
    }
}
