<?php

namespace App\Models;

use App\Traits\ApiTrait;
use App\Traits\RegistraAuditoria;
use Database\Factories\CatalogoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Base de los catálogos: nombre, código opcional, descripción y estado activo.
 * Cada catálogo concreto declara su tabla y, si los tiene, sus columnas propias, dónde se usa y reglas especiales
 * (migración: `$table->id(); $table->catalogo();`; registro: config/catalogos.php).
 */
abstract class Catalogo extends Model
{
    use ApiTrait, HasFactory, RegistraAuditoria, SoftDeletes;

    /** @var array<string> */
    protected $allowIncluded = [];

    /** @var array<string> */
    protected $allowFilter = ['id', 'nombre', 'codigo', 'activo'];

    /** @var array<string> */
    protected $allowSort = ['id', 'nombre', 'codigo', 'created_at'];

    /** Mismo valor por defecto que la columna, para que el modelo recién creado lo refleje. */
    protected $attributes = [
        'activo' => true,
    ];

    protected $fillable = [
        'nombre',
        'codigo',
        'descripcion',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    protected static function newFactory(): CatalogoFactory
    {
        return CatalogoFactory::para(static::class);
    }

    /**
     * Dónde se usa el catálogo: [tabla, columna]. Un registro en uso no se elimina: se desactiva y deja de ofrecerse.
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function usos(): array
    {
        return [];
    }

    /**
     * Si no es null, el catálogo no se puede eliminar nunca y este es el motivo que se muestra.
     */
    public static function motivoNoEliminable(): ?string
    {
        return null;
    }

    /**
     * Reglas de validación de las columnas propias del catálogo (además de las comunes).
     * Con `sometimes` para que sirvan al crear y al editar.
     *
     * @return array<string, array<mixed>|string>
     */
    public static function reglasPropias(): array
    {
        return [];
    }

    /**
     * Columnas propias que se muestran en la respuesta de la API.
     *
     * @return list<string>
     */
    public static function camposPropios(): array
    {
        return [];
    }

    /**
     * Relaciones (belongsTo a otro catálogo) que se muestran en la respuesta cuando se piden con `?included=`.
     * También deben estar en `$allowIncluded` del modelo.
     *
     * @return list<string>
     */
    public static function relacionesPropias(): array
    {
        return [];
    }
}
