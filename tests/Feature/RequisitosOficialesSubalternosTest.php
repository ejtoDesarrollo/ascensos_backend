<?php

use App\Models\Reglamento;
use App\Models\RequisitoReglamento;
use Database\Seeders\RequisitosOficialesSubalternos2025Seeder;
use Database\Seeders\RequisitosOficialesSuperiores2025Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('carga los requisitos específicos de Oficiales Subalternos (art. 29) sin tocar los del art. 28 y se puede repetir', function () {
    $reglamento = Reglamento::create(['regl_anio' => 2025, 'regl_codigoreglto' => 'R-EB-DB-0005', 'regl_nombre' => 'Prueba', 'origen' => 'texto']);
    $articulo = $reglamento->secciones()->create(['tipo' => 'articulo', 'numero' => '29', 'titulo' => 'OFICIALES SUBALTERNOS', 'pagina_inicio' => 51, 'pagina_fin' => 55, 'orden' => 1]);

    $this->seed(RequisitosOficialesSuperiores2025Seeder::class);
    $this->seed(RequisitosOficialesSubalternos2025Seeder::class);
    $this->seed(RequisitosOficialesSubalternos2025Seeder::class);

    $art29 = $reglamento->requisitos()->where('clave', 'like', 'ART29%')->get();
    $contar = fn (string $destino, ?string $area) => $art29->where('grado_destino', $destino)->where('area', $area)->count();

    expect($art29)->toHaveCount(36)
        ->and($contar('Capitán', 'operativa'))->toBe(10)
        ->and($contar('Capitán', 'administrativa'))->toBe(8)
        ->and($contar('Teniente', 'operativa'))->toBe(8)
        ->and($contar('Teniente', 'administrativa'))->toBe(8)
        ->and($contar('Teniente', null))->toBe(1)
        ->and($contar('Subteniente', null))->toBe(1)
        ->and($art29->pluck('seccion_id')->unique()->all())->toBe([$articulo->id])
        ->and($reglamento->requisitos()->where('clave', 'like', 'ART28%')->count())->toBe(63);

    expect($art29->firstWhere('clave', 'ART29_CAPI_OPE_DISCIPLINA')->parametros)->toMatchArray(['puntos_maximos_acumulados_carrera' => 20, 'puntos_maximos_en_grado' => 20])
        ->and($art29->firstWhere('clave', 'ART29_TENI_OPE_DISCIPLINA')->parametros)->toMatchArray(['puntos_maximos_acumulados_carrera' => 15, 'promocion_desde' => 2024])
        ->and($art29->firstWhere('clave', 'ART29_CAPI_ADM_CURSO_BASICO')->parametros)->toMatchArray(['promocion_desde' => 2023])
        ->and($art29->firstWhere('clave', 'ART29_TENI_OPE_CURSOS_PARACAIDISMO_CONDOR')->parametros)->toMatchArray(['asigna_puntaje' => false])
        ->and($art29->firstWhere('clave', 'ART29_TENI_ADM_CARGOS')->parametros['cargos'])->toBe(3)
        ->and($art29->firstWhere('clave', 'ART29_SUBT_EGRESO')->grado_origen)->toBeNull();
});

it('no hace nada si el reglamento 2025 no está cargado', function () {
    $this->seed(RequisitosOficialesSubalternos2025Seeder::class);

    expect(RequisitoReglamento::count())->toBe(0);
});
