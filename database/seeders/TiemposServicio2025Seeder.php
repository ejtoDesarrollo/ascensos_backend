<?php

namespace Database\Seeders;

use App\Models\Reglamento;
use App\Models\TiempoServicio;
use Illuminate\Database\Seeder;

/** Tiempos de servicio del reglamento 2025 (tablas 2 a 6 del art. 24). Se puede repetir: reemplaza los de ese reglamento. */
class TiemposServicio2025Seeder extends Seeder
{
    private const NECESIDADES = 'Conforme a necesidades institucionales';

    public function run(): void
    {
        $reglamento = Reglamento::where('regl_anio', 2025)->first();

        if (! $reglamento) {
            return;
        }

        $reglamento->tiempos()->delete();
        $orden = 0;

        foreach ($this->filas() as [$tabla, $escalafon, $categoria, $grado, $abreviatura, $anios]) {
            TiempoServicio::create([
                'reglamento_id' => $reglamento->id, 'escalafon' => $escalafon, 'categoria' => $categoria, 'grado' => $grado,
                'grado_abreviatura' => $abreviatura, 'anios' => is_int($anios) ? $anios : null,
                'condicion' => is_int($anios) ? null : $anios, 'tabla' => $tabla, 'orden' => ++$orden,
            ]);
        }
    }

    /** @return array<int, array{0: string, 1: string, 2: string, 3: string, 4: ?string, 5: int|string}> */
    private function filas(): array
    {
        $filas = [
            ['Tabla 2', 'armas', 'Oficiales Generales', 'General de Ejército', null, self::NECESIDADES],
            ['Tabla 2', 'armas', 'Oficiales Generales', 'General de División', 'GRAL.DIV.', self::NECESIDADES],
            ['Tabla 2', 'armas', 'Oficiales Generales', 'General de Brigada', 'GRAL.BRIG.', self::NECESIDADES],
            ['Tabla 2', 'armas', 'Oficiales Superiores', 'Coronel', 'CNL.', 5],
            ['Tabla 2', 'armas', 'Oficiales Superiores', 'Teniente Coronel', 'TCNL.', 5],
            ['Tabla 2', 'armas', 'Oficiales Superiores', 'Mayor', 'MY.', 5],
            ['Tabla 2', 'armas', 'Oficiales Subalternos', 'Capitán', 'CAP.', 5],
            ['Tabla 2', 'armas', 'Oficiales Subalternos', 'Teniente', 'TTE.', 5],
            ['Tabla 2', 'armas', 'Oficiales Subalternos', 'Subteniente', 'SBTTE.', 5],
            ['Tabla 3', 'armas', 'Suboficiales', 'Suboficial Maestre', 'SOF. MTRE.', self::NECESIDADES],
            ['Tabla 3', 'armas', 'Suboficiales', 'Suboficial Mayor', 'SOF. MY.', 5],
            ['Tabla 3', 'armas', 'Suboficiales', 'Suboficial Primero', 'SOF. 1RO.', 5],
            ['Tabla 3', 'armas', 'Suboficiales', 'Suboficial Segundo', 'SOF. 2DO.', 5],
            ['Tabla 3', 'armas', 'Suboficiales', 'Suboficial Inicial', 'SOF. INCL.', 5],
            ['Tabla 3', 'armas', 'Sargentos', 'Sargento Primero', 'SGTO. 1RO.', 4],
            ['Tabla 3', 'armas', 'Sargentos', 'Sargento Segundo', 'SGTO. 2DO.', 3],
            ['Tabla 3', 'armas', 'Sargentos', 'Sargento Inicial', 'SGTO. INCL.', 3],
            ['Tabla 4', 'servicios', 'Oficiales Superiores', 'Teniente Coronel', 'TCNL.', 7],
            ['Tabla 4', 'servicios', 'Oficiales Superiores', 'Mayor', 'MY.', 7],
            ['Tabla 4', 'servicios', 'Oficiales Subalternos', 'Capitán', 'CAP.', 7],
            ['Tabla 4', 'servicios', 'Oficiales Subalternos', 'Teniente', 'TTE.', 7],
            ['Tabla 4', 'servicios', 'Oficiales Subalternos', 'Subteniente', 'SBTTE.', 7],
            ['Tabla 5', 'servicios', 'Suboficiales', 'Suboficial Segundo', 'SOF. 2DO.', 7],
            ['Tabla 5', 'servicios', 'Suboficiales', 'Suboficial Inicial', 'SOF. INCL.', 7],
            ['Tabla 5', 'servicios', 'Sargentos', 'Sargento Primero', 'SGTO. 1RO.', 7],
            ['Tabla 5', 'servicios', 'Sargentos', 'Sargento Segundo', 'SGTO. 2DO.', 7],
            ['Tabla 5', 'servicios', 'Sargentos', 'Sargento Inicial', 'SGTO. INCL.', 7],
        ];

        $civil = [
            'Sub escalafón Profesional' => ['Profesional', 'PROF.'],
            'Sub escalafón Técnico' => ['Técnico', 'TEC.'],
            'Sub escalafón Administrativo' => ['Administrativo', 'ADM.'],
            'Sub escalafón de Apoyo Administrativo' => ['Apoyo Administrativo', 'APAD.'],
        ];

        foreach ($civil as $categoria => [$nombre, $sigla]) {
            foreach (['I', 'II', 'III', 'IV', 'V'] as $nivel) {
                $filas[] = ['Tabla 6', 'civil', $categoria, "{$nombre} {$nivel}", "{$sigla}{$nivel}", 6];
            }
        }

        return $filas;
    }
}
