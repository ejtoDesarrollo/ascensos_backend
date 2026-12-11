<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * En PostgreSQL, insertar filas con id explícito no avanza la secuencia de la columna `id`.
 * Después de sembrar o importar con ids fijos hay que sincronizarla para que el siguiente
 * registro creado normalmente no choque con uno existente.
 */
class Secuencias
{
    public static function sincronizar(string ...$tablas): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($tablas as $tabla) {
            DB::statement(
                "SELECT setval(pg_get_serial_sequence(?, 'id'), COALESCE((SELECT MAX(id) FROM \"{$tabla}\"), 0) + 1, false)",
                [$tabla]
            );
        }
    }
}
