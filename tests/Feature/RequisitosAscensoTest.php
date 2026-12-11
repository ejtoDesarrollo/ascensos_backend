<?php

use App\Models\Reglamento;
use App\Models\RequisitoReglamento;
use Database\Seeders\RequisitosAscenso2025Seeder;
use Database\Seeders\RequisitosBasicos2025Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('carga los requisitos de ascenso del reglamento 2025 sin tocar los básicos y se puede repetir', function () {
    $reglamento = Reglamento::create(['regl_anio' => 2025, 'regl_codigoreglto' => 'R-EB-DB-0005', 'regl_nombre' => 'Prueba', 'origen' => 'texto']);
    $articulo = $reglamento->secciones()->create(['tipo' => 'articulo', 'numero' => '25', 'titulo' => 'REQUISITOS DE ASCENSO', 'pagina_inicio' => 38, 'pagina_fin' => 40, 'orden' => 1]);

    $this->seed(RequisitosBasicos2025Seeder::class);
    $this->seed(RequisitosAscenso2025Seeder::class);
    $this->seed(RequisitosAscenso2025Seeder::class);

    $ascenso = $reglamento->requisitos()->where('tipo', 'ascenso')->get()->keyBy('clave');
    expect($ascenso)->toHaveCount(14)
        ->and($reglamento->requisitos()->where('tipo', 'basico')->count())->toBe(15)
        ->and($ascenso->pluck('seccion_id')->unique()->all())->toBe([$articulo->id])
        ->and($ascenso['PROMEDIO_FOJAS_CONCEPTO']->descripcion)->toContain('setenta y un (71) puntos')
        ->and($ascenso['CONVOCATORIA']->validacion)->toBe('automatica')
        ->and($ascenso['CONVOCATORIA']->vigencia_dias)->toBeNull()
        ->and($ascenso['SIN_VULNERAR_DDHH']->emisor)->toBe('Ministerio de Defensa')
        ->and($ascenso['SIN_VULNERAR_DDHH']->vigencia_dias)->toBe(60)
        ->and($ascenso['TITULO_ACADEMICO']->nota)->toContain('2010');
});

it('no hace nada si el reglamento 2025 no está cargado', function () {
    $this->seed(RequisitosAscenso2025Seeder::class);

    expect(RequisitoReglamento::count())->toBe(0);
});
