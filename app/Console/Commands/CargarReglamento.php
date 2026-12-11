<?php

namespace App\Console\Commands;

use App\Services\CargadorDeReglamento;
use Database\Seeders\MenuReglamentoSeeder;
use Illuminate\Console\Command;
use InvalidArgumentException;

class CargarReglamento extends Command
{
    protected $signature = 'reglamentos:cargar-texto
        {carpeta : Carpeta con los .md del reglamento}
        {--anio= : Gestión del reglamento}
        {--codigo= : Código (p. ej. R-EB-DB-0005)}
        {--nombre= : Nombre del reglamento}
        {--origen=texto : "texto" si el PDF tenía texto, "ocr" si era un escaneo}
        {--indice= : Páginas de portada e índice que no generan secciones (p. ej. 1-19)}
        {--clasificacion= : Clasificación del documento (p. ej. RESERVADO)}';

    protected $description = 'Carga el texto de un reglamento de ascensos (por página y por artículo). Repetible: reemplaza el texto del mismo año.';

    public function handle(CargadorDeReglamento $cargador): int
    {
        foreach (['anio', 'codigo', 'nombre'] as $opcion) {
            if (! $this->option($opcion)) {
                $this->error("Falta la opción --{$opcion}.");

                return self::FAILURE;
            }
        }

        try {
            $resultado = $cargador->cargar($this->argument('carpeta'), [
                'regl_anio' => (int) $this->option('anio'),
                'regl_codigoreglto' => $this->option('codigo'),
                'regl_nombre' => $this->option('nombre'),
                'origen' => $this->option('origen'),
                'clasificacion' => $this->option('clasificacion') ?: null,
                'archivo_fuente' => basename(rtrim($this->argument('carpeta'), '/\\')),
            ], $this->paginasDeIndice());
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        app(MenuReglamentoSeeder::class)->run();

        $this->info("Reglamento {$resultado['reglamento']->regl_codigoreglto} ({$resultado['reglamento']->regl_anio}): {$resultado['paginas']} páginas.");
        $this->table(['Tipo de sección', 'Cantidad'], collect($resultado['secciones'])->map(fn (int $n, string $tipo) => [$tipo, $n])->values());

        return self::SUCCESS;
    }

    /** @return array<int, int> */
    private function paginasDeIndice(): array
    {
        if (! preg_match('/^(\d+)(?:-(\d+))?$/', (string) $this->option('indice'), $m)) {
            return [];
        }

        return range((int) $m[1], (int) ($m[2] ?? $m[1]));
    }
}
