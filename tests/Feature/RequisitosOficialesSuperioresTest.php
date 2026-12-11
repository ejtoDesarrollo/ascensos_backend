<?php

use App\Models\Reglamento;
use App\Models\RequisitoReglamento;
use Database\Seeders\RequisitosOficialesGenerales2025Seeder;
use Database\Seeders\RequisitosOficialesSuperiores2025Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('carga los requisitos específicos de Oficiales Superiores (art. 28) sin tocar los del art. 26 y se puede repetir', function () {
    $reglamento = Reglamento::create(['regl_anio' => 2025, 'regl_codigoreglto' => 'R-EB-DB-0005', 'regl_nombre' => 'Prueba', 'origen' => 'texto']);
    $articulo = $reglamento->secciones()->create(['tipo' => 'articulo', 'numero' => '28', 'titulo' => 'OFICIALES SUPERIORES', 'pagina_inicio' => 45, 'pagina_fin' => 51, 'orden' => 1]);

    $this->seed(RequisitosOficialesGenerales2025Seeder::class);
    $this->seed(RequisitosOficialesSuperiores2025Seeder::class);
    $this->seed(RequisitosOficialesSuperiores2025Seeder::class);

    $art28 = $reglamento->requisitos()->where('clave', 'like', 'ART28%')->get();
    $contar = fn (string $destino, string $area) => $art28->where('grado_destino', $destino)->where('area', $area)->count();

    expect($art28)->toHaveCount(63)
        ->and($contar('Coronel', 'operativa'))->toBe(11)
        ->and($contar('Coronel', 'administrativa'))->toBe(12)
        ->and($contar('Teniente Coronel', 'operativa'))->toBe(9)
        ->and($contar('Teniente Coronel', 'administrativa'))->toBe(10)
        ->and($contar('Mayor', 'operativa'))->toBe(10)
        ->and($contar('Mayor', 'administrativa'))->toBe(11)
        ->and($art28->pluck('seccion_id')->unique()->all())->toBe([$articulo->id])
        ->and($art28->pluck('categoria')->unique()->all())->toBe(['Oficiales Superiores'])
        ->and($reglamento->requisitos()->where('clave', 'like', 'ART26%')->count())->toBe(31);

    $disciplina = $art28->firstWhere('clave', 'ART28_CORO_OPE_DISCIPLINA');
    expect($disciplina->grado_origen)->toBe('Teniente Coronel')
        ->and($disciplina->parametros)->toMatchArray(['gradual' => true, 'puntos_maximos_acumulados_carrera' => 35, 'puntos_maximos_en_grado' => 20, 'corte_promocion' => 2024]);

    expect($art28->firstWhere('clave', 'ART28_TENI_OPE_DISCIPLINA')->parametros['puntos_maximos_acumulados_carrera'])->toBe(30)
        ->and($art28->firstWhere('clave', 'ART28_MAYO_OPE_DISCIPLINA')->parametros['puntos_maximos_en_grado'])->toBe(25)
        ->and($art28->firstWhere('clave', 'ART28_MAYO_OPE_FRONTERA')->parametros)->toMatchArray(['anios_promociones_posteriores_2020' => 4, 'anios_aviacion' => 2])
        ->and($art28->firstWhere('clave', 'ART28_MAYO_OPE_CARGOS')->parametros)->toMatchArray(['anios_en_el_cargo' => 3, 'asigna_puntaje' => false]);
});

it('no hace nada si el reglamento 2025 no está cargado', function () {
    $this->seed(RequisitosOficialesSuperiores2025Seeder::class);

    expect(RequisitoReglamento::count())->toBe(0);
});
