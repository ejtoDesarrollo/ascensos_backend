<?php

namespace App\Console\Commands;

use App\Services\CargadorDeReglas;
use Illuminate\Console\Command;
use InvalidArgumentException;
use JsonException;

class CargarReglas extends Command
{
    protected $signature = 'reglamentos:cargar-reglas
        {archivo : Archivo JSON con las reglas del reglamento}
        {--validar : Solo validar el documento, sin guardar nada}';

    protected $description = 'Valida y carga las reglas de un reglamento desde un JSON: guarda el documento completo y lo proyecta a las tablas. Repetible.';

    public function handle(CargadorDeReglas $reglas): int
    {
        $archivo = $this->argument('archivo');

        if (! is_file($archivo)) {
            $this->error("No existe el archivo {$archivo}.");

            return self::FAILURE;
        }

        try {
            $documento = json_decode((string) file_get_contents($archivo), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $this->error('El archivo no es un JSON válido: '.$e->getMessage());

            return self::FAILURE;
        }

        if (! is_array($documento)) {
            $this->error('El archivo no contiene un documento de reglas.');

            return self::FAILURE;
        }

        if ($this->option('validar')) {
            $errores = $reglas->validar($documento);

            if ($errores) {
                $this->error("El documento no es válido:\n- ".implode("\n- ", array_unique($errores)));

                return self::FAILURE;
            }

            $this->info('El documento es válido: '.count($documento['requisitos']).' requisitos y '.count($documento['tiempos_servicio']).' tiempos de servicio.');

            return self::SUCCESS;
        }

        try {
            $resultado = $reglas->cargar($documento);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Reglamento {$resultado['reglamento']->regl_codigoreglto} ({$resultado['reglamento']->regl_anio}): {$resultado['requisitos']} requisitos y {$resultado['tiempos']} tiempos de servicio cargados.");

        if ($resultado['sin_articulo']) {
            $this->warn("{$resultado['sin_articulo']} requisitos apuntan a un artículo que no está en el texto cargado (quedan sin enlace).");
        }

        return self::SUCCESS;
    }
}
