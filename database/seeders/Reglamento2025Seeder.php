<?php

namespace Database\Seeders;

use App\Models\Grado;
use App\Models\Reglamento;
use App\Services\VinculadorDeCatalogo;
use Illuminate\Database\Seeder;

/**
 * Deja listo el reglamento 2025 para probar: asegura su registro y carga los tiempos de servicio y todos los requisitos.
 * Se puede repetir. No trae el texto del reglamento (reservado): ese se carga con `reglamentos:cargar-texto` desde los md privados.
 * Sin el texto, los requisitos quedan sin vínculo al artículo, pero se pueden consultar igual.
 * Si el catálogo de grados ya está cargado (CatalogoPersonalSeeder), deja las reglas vinculadas a sus identificadores.
 */
class Reglamento2025Seeder extends Seeder
{
    public function run(): void
    {
        $reglamento = Reglamento::firstOrCreate(['regl_anio' => 2025], [
            'regl_codigoreglto' => 'R-EB-DB-0005',
            'regl_nombre' => 'Reglamento Específico de Ascenso del Personal del Ejército',
            'estado_version' => 'vigente',
            'origen' => 'texto',
            'clasificacion' => 'RESERVADO',
        ]);

        $this->call([
            TiemposServicio2025Seeder::class,
            RequisitosBasicos2025Seeder::class,
            RequisitosAscenso2025Seeder::class,
            RequisitosOficialesGenerales2025Seeder::class,
            RequisitosOficialesSuperiores2025Seeder::class,
            RequisitosOficialesSubalternos2025Seeder::class,
            RequisitosSuboficialesSargentos2025Seeder::class,
            RequisitosServiciosCivil2025Seeder::class,
        ]);

        if (Grado::exists()) {
            app(VinculadorDeCatalogo::class)->vincular($reglamento);
        }
    }
}
