<?php

namespace Tests\Unit;

use App\Services\Importador\ImportadorBase;
use Tests\TestCase;

class ImportadorBaseVaciadoTest extends TestCase
{
    private function importador(): object
    {
        return new class extends ImportadorBase
        {
            protected function tablasAVaciar(): array
            {
                return [];
            }

            protected function tablasConId(): array
            {
                return [];
            }

            protected function ejecutar(): void {}

            /** @return array{0: array<int, string>, 1: array<int, string>} */
            public function repartir(array $tablas, array $llaves): array
            {
                return $this->repartirVaciado($tablas, $llaves);
            }
        };
    }

    public function test_si_nada_de_afuera_las_referencia_se_truncan_todas(): void
    {
        [$truncar, $borrar] = $this->importador()->repartir(['detalles', 'cabeceras'], [['detalles', 'cabeceras'], ['cabeceras', 'cabeceras']]);

        $this->assertSame(['detalles', 'cabeceras'], $truncar);
        $this->assertSame([], $borrar);
    }

    public function test_una_tabla_referenciada_desde_fuera_de_la_lista_se_borra_con_delete(): void
    {
        // users (fuera de la lista) apunta a reparticiones: no se puede truncar reparticiones sin users.
        [$truncar, $borrar] = $this->importador()->repartir(['procesos', 'reparticiones'], [['users', 'reparticiones'], ['procesos', 'reparticiones']]);

        $this->assertSame(['procesos'], $truncar);
        $this->assertSame(['reparticiones'], $borrar);
    }

    public function test_el_efecto_se_propaga_a_las_tablas_que_dependen_de_una_que_ya_no_se_trunca(): void
    {
        // users -> a; a -> b: a no se trunca (la referencia users); entonces b tampoco (la referencia a, que no se trunca).
        [$truncar, $borrar] = $this->importador()->repartir(['a', 'b', 'c'], [['users', 'a'], ['a', 'b']]);

        $this->assertSame(['c'], $truncar);
        $this->assertSame(['a', 'b'], $borrar);
    }

    public function test_conserva_el_orden_de_la_lista_en_ambos_grupos(): void
    {
        [$truncar, $borrar] = $this->importador()->repartir(['z', 'y', 'x', 'w'], [['users', 'y'], ['users', 'w']]);

        $this->assertSame(['z', 'x'], $truncar);
        $this->assertSame(['y', 'w'], $borrar);
    }
}
