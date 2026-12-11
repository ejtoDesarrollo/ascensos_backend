<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Personal de ascensos, sincronizado desde la API de personal. `persona_id` es el identificador de esa API.
 */
class PersonaAscenso extends Model
{
    use SoftDeletes;

    protected $table = 'personas_ascenso';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'fecha_alta' => 'date',
            'fecha_baja' => 'date',
            'fecha_reincorporacion' => 'date',
            'fecha_ascenso' => 'date',
            'fecha_nacimiento' => 'date',
        ];
    }

    /**
     * Los grados que existen en el personal (`grado_id` → descripción), en orden de grado. El catálogo `grados` de la base original está
     * vacío: los identificadores de grado vienen de la API de personal, así que de ahí se toman los nombres.
     *
     * @return Collection<int, string>
     */
    public static function gradosConocidos(): Collection
    {
        // El almacén `array` vive solo durante la petición: evita repetir la consulta por cada fila de un listado.
        return Cache::store('array')->rememberForever('grados_conocidos', fn () => static::query()->whereNotNull('grado_id')->whereNotNull('grado_descripcion')
            ->select(['grado_id', 'grado_descripcion'])->distinct()->orderBy('grado_id')->get()
            ->unique('grado_id')->mapWithKeys(fn (self $p) => [(int) $p->grado_id => $p->grado_descripcion]));
    }
}
