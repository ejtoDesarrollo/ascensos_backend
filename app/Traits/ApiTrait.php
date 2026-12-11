<?php

namespace App\Traits;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Trait ApiTrait
 *
 * Proporciona scopes reutilizables para APIs REST siguiendo convenciones JSON:API.
 * Permite a los clientes controlar relaciones incluidas, filtros, ordenamiento
 * y paginación mediante parámetros de consulta HTTP.
 *
 * Uso en el modelo:
 * ```php
 * use App\Traits\ApiTrait;
 *
 * class Vehiculo extends Model
 * {
 *     use ApiTrait;
 *
 *     protected $allowIncluded = ['usuario', 'documentos'];
 *     protected $allowFilter   = ['id', 'placa', 'marca', 'user_id'];
 *     protected $allowSort     = ['id', 'placa', 'created_at'];
 * }
 * ```
 *
 * Uso en el controlador:
 * ```php
 * Vehiculo::included()->filter()->sort()->getOrPaginate();
 * ```
 *
 * Parámetros HTTP soportados:
 * - `?included=relation1,relation2`        → carga relaciones permitidas
 * - `?filter[campo]=valor`                 → filtra por campo (LIKE o whereIn para IDs)
 * - `?sort=campo,-otro_campo`              → ordena asc/desc (prefijo `-` para desc)
 * - `?perPage=25`                          → pagina resultados (máx. 100 por defecto)
 */
trait ApiTrait
{
    /**
     * Scope para cargar relaciones permitidas mediante el parámetro `included`.
     *
     * Compara las relaciones solicitadas contra `$allowIncluded` definido en el modelo
     * e ignora silenciosamente cualquier relación no permitida.
     *
     * Ejemplo de petición: `GET /api-v1/vehiculos?included=usuario,documentos`
     */
    public function scopeIncluded(Builder $query): Builder
    {
        if (empty($this->allowIncluded) || empty(request('included'))) {
            return $query;
        }

        $allowed = collect($this->allowIncluded);

        $relations = collect(explode(',', request('included')))
            ->filter(fn (string $relation) => $allowed->contains($relation))
            ->values()
            ->all();

        return $query->with($relations);
    }

    /**
     * Scope para filtrar resultados mediante el parámetro `filter`.
     *
     * Comportamiento según el tipo de campo:
     * - Campos ID (`id`, `*_id`, `*_id_*`): usa `whereIn` con lista separada por comas.
     * - Campos con cast `boolean`: compara por valor (`1`, `0`, `true`, `false`).
     * - Campos con cast `integer`: valor exacto, admite lista separada por comas (`filter[gestion]=2025,2026`).
     * - Otros campos: usa `LIKE` (o `ILIKE` en PostgreSQL) con búsqueda parcial `%valor%`.
     *
     * Solo se aplican los filtros cuyos campos estén en `$allowFilter` del modelo.
     *
     * Ejemplo de petición: `GET /api-v1/vehiculos?filter[marca]=Toyota&filter[user_id]=1,2`
     */
    public function scopeFilter(Builder $query): Builder
    {
        if (empty($this->allowFilter) || empty(request('filter'))) {
            return $query;
        }

        $allowed = collect($this->allowFilter);
        $likeOperator = $this->resolveLikeOperator();

        foreach (request('filter') as $field => $value) {
            if (! $allowed->contains($field)) {
                continue;
            }

            if ($this->isIdField($field)) {
                $query->whereIn($field, explode(',', $value));
            } elseif ($this->hasCast($field, ['bool', 'boolean'])) {
                // Con LIKE, `filter[activo]=1` nunca coincidía en PostgreSQL (compara con el texto 'true').
                $query->where($field, filter_var($value, FILTER_VALIDATE_BOOLEAN));
            } elseif ($this->hasCast($field, ['int', 'integer'])) {
                // Con LIKE, PostgreSQL rechaza comparar un entero con texto y SQLite daba coincidencias parciales.
                $query->whereIn($field, array_map('intval', explode(',', $value)));
            } else {
                $query->where($field, $likeOperator, '%'.$value.'%');
            }
        }

        return $query;
    }

    /**
     * Scope para ordenar resultados mediante el parámetro `sort`.
     *
     * Soporta múltiples campos separados por coma. Prefijando el campo con `-`
     * se ordena de forma descendente.
     *
     * Solo se aplican los ordenamientos cuyos campos estén en `$allowSort` del modelo.
     *
     * Ejemplo de petición: `GET /api-v1/vehiculos?sort=-created_at,placa`
     * → Ordena por `created_at DESC`, luego por `placa ASC`.
     */
    public function scopeSort(Builder $query): Builder
    {
        if (empty($this->allowSort) || empty(request('sort'))) {
            return $query;
        }

        $allowed = collect($this->allowSort);

        foreach (explode(',', request('sort')) as $sortField) {
            $direction = 'asc';

            if (str_starts_with($sortField, '-')) {
                $direction = 'desc';
                $sortField = substr($sortField, 1);
            }

            if ($allowed->contains($sortField)) {
                $query->orderBy($sortField, $direction);
            }
        }

        return $query;
    }

    /**
     * Scope para paginar o retornar todos los resultados según el parámetro `perPage`.
     *
     * Si se proporciona `perPage`, retorna una instancia `LengthAwarePaginator`.
     * En caso contrario, retorna una `Collection` con todos los resultados.
     *
     * El valor de `perPage` se limita al máximo permitido para evitar consultas abusivas.
     *
     * Ejemplo de petición: `GET /api-v1/vehiculos?perPage=25`
     *
     * @param  int  $maxPerPage  Límite máximo de registros por página (por defecto 100).
     * @return LengthAwarePaginator|Collection
     */
    public function scopeGetOrPaginate(Builder $query, int $maxPerPage = 100): mixed
    {
        $perPage = intval(request('perPage', 0));

        if ($perPage > 0) {
            return $query->paginate(min($perPage, $maxPerPage));
        }

        return $query->get();
    }

    /**
     * Determina si un campo corresponde a una clave foránea o identificador.
     *
     * Se considera campo ID cuando:
     * - Es exactamente `id`
     * - Termina en `_id` (e.g. `user_id`, `vehiculo_id`)
     * - Contiene `_id_` en medio del nombre (e.g. `tipo_id_externo`)
     */
    private function isIdField(string $field): bool
    {
        return $field === 'id'
            || str_ends_with($field, '_id')
            || str_contains($field, '_id_');
    }

    /**
     * Resuelve el operador de búsqueda parcial según el driver de base de datos.
     *
     * PostgreSQL soporta `ILIKE` para búsquedas case-insensitive nativas.
     * SQLite y MySQL usan `LIKE`, que en la mayoría de configuraciones
     * ya es case-insensitive para caracteres ASCII.
     *
     * @return string `ILIKE` para PostgreSQL, `LIKE` para cualquier otro driver.
     */
    private function resolveLikeOperator(): string
    {
        return config('database.default') === 'pgsql' ? 'ILIKE' : 'LIKE';
    }
}
