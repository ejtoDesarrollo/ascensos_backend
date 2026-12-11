<?php

use App\Models\Reglamento;
use App\Models\RequisitoReglamento;
use Database\Seeders\RequisitosAscenso2025Seeder;
use Database\Seeders\RequisitosOficialesGenerales2025Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('carga los requisitos específicos de Oficiales Generales (art. 26) y se puede repetir sin tocar otros requisitos', function () {
    $reglamento = Reglamento::create(['regl_anio' => 2025, 'regl_codigoreglto' => 'R-EB-DB-0005', 'regl_nombre' => 'Prueba', 'origen' => 'texto']);
    $articulo = $reglamento->secciones()->create(['tipo' => 'articulo', 'numero' => '26', 'titulo' => 'REQUISITOS ESPECÍFICOS', 'pagina_inicio' => 41, 'pagina_fin' => 44, 'orden' => 1]);

    $this->seed(RequisitosAscenso2025Seeder::class);
    $this->seed(RequisitosOficialesGenerales2025Seeder::class);
    $this->seed(RequisitosOficialesGenerales2025Seeder::class);

    $porGrado = $reglamento->requisitos()->where('tipo', 'especifico')->get()->groupBy('grado_destino');
    expect($porGrado['General de Ejército'])->toHaveCount(1)
        ->and($porGrado['General de División'])->toHaveCount(4)
        ->and($porGrado['General de Brigada']->where('area', 'operativa'))->toHaveCount(12)
        ->and($porGrado['General de Brigada']->where('area', 'administrativa'))->toHaveCount(14)
        ->and($reglamento->requisitos()->where('tipo', 'ascenso')->count())->toBe(0 + 14)
        ->and($reglamento->requisitos()->where('tipo', 'especifico')->pluck('seccion_id')->unique()->all())->toBe([$articulo->id]);

    $demeritos = $reglamento->requisitos()->where('clave', 'ART26_GB_OPE_DEMERITOS_40')->sole();
    expect($demeritos->parametros)->toMatchArray(['gradual' => true, 'puntos_maximos_perdidos' => 40, 'promocion_desde' => 1995])
        ->and($demeritos->grado_origen)->toBe('Coronel')
        ->and($demeritos->escalafon)->toBe('armas');

    expect($reglamento->requisitos()->where('clave', 'ART26_GD_ANIOS_SERVICIO')->sole()->parametros)->toBe(['anios_servicio_continuo' => 32]);
});

it('no hace nada si el reglamento 2025 no está cargado', function () {
    $this->seed(RequisitosOficialesGenerales2025Seeder::class);

    expect(RequisitoReglamento::count())->toBe(0);
});
