<?php

use App\Models\Reglamento;
use App\Models\RequisitoReglamento;
use Database\Seeders\RequisitosBasicos2025Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('carga los requisitos básicos del reglamento 2025 con su vigencia y emisor, y se puede repetir', function () {
    $reglamento = Reglamento::create(['regl_anio' => 2025, 'regl_codigoreglto' => 'R-EB-DB-0005', 'regl_nombre' => 'Prueba', 'origen' => 'texto']);
    $articulo = $reglamento->secciones()->create(['tipo' => 'articulo', 'numero' => '24', 'titulo' => 'REQUISITOS BÁSICOS', 'pagina_inicio' => 35, 'pagina_fin' => 38, 'orden' => 1]);

    $this->seed(RequisitosBasicos2025Seeder::class);
    $this->seed(RequisitosBasicos2025Seeder::class);

    $requisitos = $reglamento->requisitos()->where('tipo', 'basico')->get()->keyBy('clave');
    expect($requisitos)->toHaveCount(15)
        ->and($requisitos->pluck('seccion_id')->unique()->all())->toBe([$articulo->id])
        ->and($requisitos['CERT_MEDICO']->vigencia_dias)->toBe(30)
        ->and($requisitos['CERT_PSICODIAGNOSTICO']->vigencia_dias)->toBe(120)
        ->and($requisitos['REJAP']->vigencia_dias)->toBe(60)
        ->and($requisitos['TIEMPO_SERVICIO']->validacion)->toBe('automatica')
        ->and($requisitos['SOLVENCIA_FISCAL']->aplica_a)->toContain('Coronel')
        ->and($requisitos['POSTULACION_UNICA']->validacion)->toBe('condicion')
        ->and($requisitos['POSTULACION_UNICA']->vigencia_dias)->toBeNull()
        ->and($requisitos['EVALUACION_FISICA']->emisor)->toBe('Departamento III – Operaciones');
});

it('no hace nada si el reglamento 2025 no está cargado', function () {
    $this->seed(RequisitosBasicos2025Seeder::class);

    expect(RequisitoReglamento::count())->toBe(0);
});
