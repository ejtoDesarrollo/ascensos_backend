<?php

namespace App\Console\Commands;

use App\Services\ImportadorLegado;
use Illuminate\Console\Command;

class ImportarLegado extends Command
{
    protected $signature = 'legado:importar {--force : No pedir confirmación}';

    protected $description = 'Importa los datos del sistema anterior (conexión "legado") y verifica los conteos. Vacía las tablas de negocio antes de importar.';

    public function handle(): int
    {
        if (! class_exists(ImportadorLegado::class)) {
            $this->error('Este sistema no tiene importador: cree App\Services\ImportadorLegado (extiende Importador\ImportadorBase).');

            return self::FAILURE;
        }

        $importador = app(ImportadorLegado::class);
        $base = config('database.connections.legado.database');

        if (! $this->option('force') && ! $this->confirm("Se vaciarán {$importador->descripcion()} y se importarán desde «{$base}». ¿Continuar?")) {
            return self::FAILURE;
        }

        $inicio = microtime(true);
        $resultado = $importador->importar(fn (string $mensaje) => $this->line("  · {$mensaje}"));

        $this->newLine();
        $this->info('Conteos');
        $diferencias = 0;
        $this->table(['Tabla', 'Origen', 'Importado', ''], collect($resultado['conteos'])->map(function (array $c, string $tabla) use (&$diferencias) {
            $ok = $c['origen'] === $c['importado'];
            $diferencias += $ok ? 0 : 1;

            return [$tabla, $c['origen'], $c['importado'], $ok ? 'OK' : 'DIFERENCIA'];
        })->values());

        if ($resultado['correcciones']) {
            $this->info('Correcciones y anomalías');
            $this->table(['Detalle', 'Filas'], collect($resultado['correcciones'])->map(fn (int $n, string $detalle) => [$detalle, $n])->values());
        }

        $this->line(sprintf('Tiempo: %.1f s', microtime(true) - $inicio));

        if ($diferencias) {
            $this->error("{$diferencias} tablas con diferencias.");

            return self::FAILURE;
        }

        $this->info('Importación completa: todas las tablas coinciden con el origen.');

        return self::SUCCESS;
    }
}
