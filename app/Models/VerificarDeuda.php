<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Resultado de un control de deudas para una persona en una gestión. Si tiene observaciones puede llevar un PDF de respaldo,
 * guardado en el disco privado (`ver_documento` es su ruta relativa).
 */
class VerificarDeuda extends Model
{
    use SoftDeletes;

    public const SIN_OBSERVACIONES = 'Sin Observaciones';

    public const CON_OBSERVACIONES = 'Con Observaciones';

    public const ESTADOS = [self::SIN_OBSERVACIONES, self::CON_OBSERVACIONES];

    public const DISCO = 'local';

    public const CARPETA = 'verificar_deudas';

    protected $table = 'verificar_deudas';

    protected $primaryKey = 'ver_id';

    protected $fillable = ['persona_id', 'ctrl_id', 'ver_anio', 'ver_estado', 'ver_observacion', 'ver_documento', 'ver_fecha', 'ver_usuario'];

    protected function casts(): array
    {
        return ['ver_anio' => 'integer', 'ver_fecha' => 'datetime'];
    }

    public function control(): BelongsTo
    {
        return $this->belongsTo(ControlDeuda::class, 'ctrl_id', 'ctrl_id')->withTrashed();
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(PersonaAscenso::class, 'persona_id', 'persona_id');
    }

    public function verificador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ver_usuario');
    }
}
