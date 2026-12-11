<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Una versión del reglamento de ascensos (por gestión). Su texto vive en `paginas` (fiel al PDF) y `secciones` (árbol citable).
 */
class Reglamento extends Model
{
    use SoftDeletes;

    protected $table = 'reglamentos';

    protected $fillable = [
        'regl_anio', 'regl_codigoreglto', 'regl_nombre', 'regl_resolucion_url', 'regl_estado',
        'fecha_aprobacion', 'vigente_desde', 'vigente_hasta', 'origen', 'clasificacion', 'archivo_fuente', 'hash_fuente', 'estado_version',
    ];

    protected function casts(): array
    {
        return [
            'regl_anio' => 'integer',
            'regl_estado' => 'boolean',
            'fecha_aprobacion' => 'date',
            'vigente_desde' => 'date',
            'vigente_hasta' => 'date',
        ];
    }

    public const ESTADOS = ['borrador', 'vigente', 'cerrada'];

    /** Una versión cerrada es histórico: no se modifica. */
    public function estaCerrado(): bool
    {
        return $this->estado_version === 'cerrada';
    }

    public function gestiones(): HasMany
    {
        return $this->hasMany(GestionReglamento::class)->orderBy('gestion');
    }

    public function paginas(): HasMany
    {
        return $this->hasMany(ReglamentoPagina::class)->orderBy('pagina');
    }

    public function secciones(): HasMany
    {
        return $this->hasMany(ReglamentoSeccion::class)->orderBy('orden');
    }

    public function tiempos(): HasMany
    {
        return $this->hasMany(TiempoServicio::class)->orderBy('orden');
    }

    public function requisitos(): HasMany
    {
        return $this->hasMany(RequisitoReglamento::class)->orderBy('orden');
    }
}
