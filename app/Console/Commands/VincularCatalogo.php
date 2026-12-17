<?php

namespace App\Console\Commands;

use App\Models\Grado;
use App\Models\Reglamento;
use App\Services\VinculadorDeCatalogo;
use Illuminate\Console\Command;
use InvalidArgumentException;

class VincularCatalogo extends Command
{
    protected $signature = 'reglamentos:vincular-catalogo
        {anio? : Año del reglamento (por defecto, todos los que no están cerrados)}';

    protected $description = 'Llena los identificadores de escalafón, subescalafón y grado de las reglas y tiempos de servicio a partir de sus nombres.';

    public function handle(VinculadorDeCatalogo $vinculador): int
    {
        $reglamentos = Reglamento::query()
            ->when($this->argument('anio'), fn ($q, $anio) => $q->where('regl_anio', (int) $anio), fn ($q) => $q->where('estado_version', '!=', 'cerrada'))
            ->orderBy('regl_anio')->get();

        if ($reglamentos->isEmpty()) {
            $this->error('No hay reglamentos que vincular.');

            return self::FAILURE;
        }

        if (Grado::doesntExist()) {
            $this->error('El catálogo de grados está vacío. Cárguelo primero: php artisan db:seed --class=CatalogoPersonalSeeder');

            return self::FAILURE;
        }

        foreach ($reglamentos as $reglamento) {
            try {
                $resultado = $vinculador->vincular($reglamento);
            } catch (InvalidArgumentException $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }

            $this->info("Reglamento {$reglamento->regl_anio}: {$resultado['requisitos']} requisitos y {$resultado['tiempos']} tiempos revisados.");

            foreach ($resultado['faltantes'] as $faltante) {
                $this->warn("  Sin correspondencia: {$faltante}");
            }
        }

        return self::SUCCESS;
    }
}
