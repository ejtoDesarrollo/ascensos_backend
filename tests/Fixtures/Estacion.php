<?php

namespace Tests\Fixtures;

use App\Models\Catalogo;

/**
 * Catálogo de prueba que forma parte del funcionamiento del sistema y no se puede eliminar.
 */
class Estacion extends Catalogo
{
    protected $table = 'estaciones';

    public static function motivoNoEliminable(): ?string
    {
        return 'Las estaciones forman parte del funcionamiento del sistema y no se pueden eliminar.';
    }
}
