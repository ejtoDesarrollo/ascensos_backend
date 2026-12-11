<?php

namespace App\Console\Commands;

use App\Models\Reglamento;
use App\Models\ReglamentoDocumento;
use App\Services\CargadorDeReglas;
use Illuminate\Console\Command;

class ExportarReglas extends Command
{
    protected $signature = 'reglamentos:exportar-reglas
        {anio : Año del reglamento}
        {archivo? : Ruta del archivo JSON (por defecto storage/app/private/reglamentos/<año>/reglas.json)}
        {--desde-tablas : Armar el documento con lo que hoy hay en las tablas, aunque exista el documento guardado}';

    protected $description = 'Exporta a JSON las reglas (requisitos y tiempos de servicio) de un reglamento. Usa el documento guardado si existe.';

    public function handle(CargadorDeReglas $reglas): int
    {
        $reglamento = Reglamento::where('regl_anio', (int) $this->argument('anio'))->first();

        if (! $reglamento) {
            $this->error('No existe un reglamento de ese año.');

            return self::FAILURE;
        }

        $guardado = $this->option('desde-tablas') ? null : ReglamentoDocumento::where('reglamento_id', $reglamento->id)->where('tipo', CargadorDeReglas::TIPO)->first();
        $documento = $guardado?->contenido ?? $reglas->exportar($reglamento);

        $archivo = $this->argument('archivo') ?: storage_path("app/private/reglamentos/{$reglamento->regl_anio}/reglas.json");

        if (! is_dir(dirname($archivo))) {
            mkdir(dirname($archivo), 0775, true);
        }

        file_put_contents($archivo, json_encode($documento, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");

        $origen = $guardado ? 'documento guardado' : 'tablas';
        $this->info("Exportado desde {$origen}: ".count($documento['requisitos']).' requisitos y '.count($documento['tiempos_servicio'])." tiempos de servicio → {$archivo}");

        return self::SUCCESS;
    }
}
