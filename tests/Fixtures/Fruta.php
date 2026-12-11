<?php

namespace Tests\Fixtures;

use App\Models\Catalogo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catálogo de prueba (tabla `frutas`, creada en CatalogoApiTest): con una columna propia y un uso que impide eliminar.
 */
class Fruta extends Catalogo
{
    protected $table = 'frutas';

    /** @var array<string> */
    protected $allowIncluded = ['estacion'];

    protected $fillable = ['nombre', 'codigo', 'descripcion', 'activo', 'color', 'estacion_id'];

    public function estacion(): BelongsTo
    {
        return $this->belongsTo(Estacion::class);
    }

    public static function usos(): array
    {
        return [['jugos', 'fruta_id']];
    }

    public static function reglasPropias(): array
    {
        return [
            'color' => ['sometimes', 'nullable', 'string', 'max:30'],
            'estacion_id' => ['sometimes', 'nullable', 'integer', 'exists:estaciones,id'],
        ];
    }

    public static function camposPropios(): array
    {
        return ['color', 'estacion_id'];
    }

    public static function relacionesPropias(): array
    {
        return ['estacion'];
    }
}
