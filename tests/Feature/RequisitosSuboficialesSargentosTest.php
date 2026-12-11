<?php

use App\Models\Reglamento;
use App\Models\RequisitoReglamento;
use Database\Seeders\RequisitosOficialesSubalternos2025Seeder;
use Database\Seeders\RequisitosSuboficialesSargentos2025Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('carga los requisitos específicos de Suboficiales y Sargentos (art. 30) sin tocar los del art. 29 y se puede repetir', function () {
    $reglamento = Reglamento::create(['regl_anio' => 2025, 'regl_codigoreglto' => 'R-EB-DB-0005', 'regl_nombre' => 'Prueba', 'origen' => 'texto']);
    $articulo = $reglamento->secciones()->create(['tipo' => 'articulo', 'numero' => '30', 'titulo' => 'SUBOFICIALES Y SARGENTOS', 'pagina_inicio' => 56, 'pagina_fin' => 67, 'orden' => 1]);

    $this->seed(RequisitosOficialesSubalternos2025Seeder::class);
    $this->seed(RequisitosSuboficialesSargentos2025Seeder::class);
    $this->seed(RequisitosSuboficialesSargentos2025Seeder::class);

    $art30 = $reglamento->requisitos()->where('clave', 'like', 'ART30%')->get();
    $contar = fn (string $origen, ?string $area) => $art30->where('grado_origen', $origen)->where('area', $area)->count();

    expect($art30)->toHaveCount(110)
        ->and($contar('Suboficial Mayor', 'operativa'))->toBe(11)
        ->and($contar('Suboficial Mayor', 'administrativa'))->toBe(12)
        ->and($contar('Suboficial Primero', 'operativa'))->toBe(10)
        ->and($contar('Suboficial Primero', 'administrativa'))->toBe(11)
        ->and($contar('Suboficial Segundo', 'operativa'))->toBe(8)
        ->and($contar('Suboficial Segundo', 'administrativa'))->toBe(9)
        ->and($contar('Suboficial Inicial', 'operativa'))->toBe(9)
        ->and($contar('Suboficial Inicial', 'administrativa'))->toBe(9)
        ->and($contar('Sargento Primero', 'operativa'))->toBe(7)
        ->and($contar('Sargento Primero', 'administrativa'))->toBe(8)
        ->and($contar('Sargento Segundo', 'operativa'))->toBe(4)
        ->and($contar('Sargento Segundo', 'administrativa'))->toBe(4)
        ->and($contar('Sargento Inicial', 'operativa'))->toBe(3)
        ->and($contar('Sargento Inicial', 'administrativa'))->toBe(3)
        ->and($contar('Sargento Inicial', null))->toBe(1)
        ->and($art30->pluck('seccion_id')->unique()->all())->toBe([$articulo->id])
        ->and($art30->pluck('categoria')->unique()->all())->toBe(['Suboficiales y Sargentos'])
        ->and($reglamento->requisitos()->where('clave', 'like', 'ART29%')->count())->toBe(36);

    expect($art30->firstWhere('clave', 'ART30_SMTRE_OPE_DISCIPLINA')->parametros)->toMatchArray(['puntos_maximos_acumulados_carrera' => 40, 'promocion_desde' => 1995])
        ->and($art30->firstWhere('clave', 'ART30_SMAY_OPE_DISCIPLINA')->parametros)->toMatchArray(['puntos_maximos_acumulados_carrera' => 35, 'puntos_maximos_en_grado' => 35])
        ->and($art30->firstWhere('clave', 'ART30_SINI_OPE_DISCIPLINA')->parametros)->toMatchArray(['puntos_maximos_acumulados_carrera' => 20, 'puntos_maximos_en_grado' => 25])
        ->and($art30->firstWhere('clave', 'ART30_GSEG_OPE_DISCIPLINA')->parametros)->toMatchArray(['puntos_maximos_acumulados_carrera' => 10, 'promocion_desde' => 2024])
        ->and($art30->firstWhere('clave', 'ART30_GSEG_ADM_DISCIPLINA')->parametros['puntos_maximos_acumulados_carrera'])->toBe(15)
        ->and($art30->firstWhere('clave', 'ART30_SSEG_OPE_CARGOS')->parametros)->toMatchArray(['cargos' => 4, 'anios_en_el_cargo' => 3, 'asigna_puntaje' => false])
        ->and($art30->firstWhere('clave', 'ART30_SPRI_OPE_CENCAP')->parametros)->toMatchArray(['cursos' => 2, 'promocion_desde' => 2020])
        ->and($art30->firstWhere('clave', 'ART30_GINI_EGRESO')->grado_origen)->toBeNull();
});

it('no hace nada si el reglamento 2025 no está cargado', function () {
    $this->seed(RequisitosSuboficialesSargentos2025Seeder::class);

    expect(RequisitoReglamento::count())->toBe(0);
});
