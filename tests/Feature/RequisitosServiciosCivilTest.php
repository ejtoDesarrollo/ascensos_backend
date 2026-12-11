<?php

use App\Models\Reglamento;
use App\Models\RequisitoReglamento;
use Database\Seeders\RequisitosServiciosCivil2025Seeder;
use Database\Seeders\RequisitosSuboficialesSargentos2025Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('carga los requisitos específicos de Servicios y Civil (arts. 31 a 34) sin tocar los del art. 30 y se puede repetir', function () {
    $reglamento = Reglamento::create(['regl_anio' => 2025, 'regl_codigoreglto' => 'R-EB-DB-0005', 'regl_nombre' => 'Prueba', 'origen' => 'texto']);
    $articulo = $reglamento->secciones()->create(['tipo' => 'articulo', 'numero' => '34', 'titulo' => 'PARA EL ESCALAFÓN DEL PERSONAL CIVIL', 'pagina_inicio' => 72, 'pagina_fin' => 72, 'orden' => 1]);

    $this->seed(RequisitosSuboficialesSargentos2025Seeder::class);
    $this->seed(RequisitosServiciosCivil2025Seeder::class);
    $this->seed(RequisitosServiciosCivil2025Seeder::class);

    $porArticulo = fn (string $n) => $reglamento->requisitos()->where('clave', 'like', "ART{$n}%")->get();

    expect($porArticulo('31'))->toHaveCount(8)
        ->and($porArticulo('32'))->toHaveCount(4)
        ->and($porArticulo('33'))->toHaveCount(10)
        ->and($porArticulo('34'))->toHaveCount(10)
        ->and($reglamento->requisitos()->where('clave', 'like', 'ART30%')->count())->toBe(110)
        ->and($porArticulo('31')->pluck('escalafon')->unique()->all())->toBe(['servicios'])
        ->and($porArticulo('34')->pluck('escalafon')->unique()->all())->toBe(['civil'])
        ->and($porArticulo('34')->pluck('seccion_id')->unique()->all())->toBe([$articulo->id])
        ->and($porArticulo('34')->pluck('categoria')->unique()->sort()->values()->all())->toBe(['Sub escalafón Administrativo', 'Sub escalafón Profesional', 'Sub escalafón Técnico', 'Sub escalafón de Apoyo Administrativo']);

    $art31 = $porArticulo('31');
    expect($art31->firstWhere('clave', 'ART31_TCNL_FRONTERA')->parametros)->toMatchArray(['anios_en_frontera' => 2, 'gestion_desde' => 2024, 'asigna_puntaje' => false])
        ->and($art31->firstWhere('clave', 'ART31_MAYO_FRONTERA')->parametros['anios_en_frontera'])->toBe(3)
        ->and($art31->firstWhere('clave', 'ART31_TCNL_FRONTERA')->grado_origen)->toBe('Mayor')
        ->and($porArticulo('33')->firstWhere('clave', 'ART33_SINI_FRONTERA')->parametros['anios_en_frontera'])->toBe(3)
        ->and($porArticulo('34')->firstWhere('clave', 'ART34_PROF_MAESTRIA')->parametros)->toMatchArray(['gradual' => true, 'gestion_desde' => 2024])
        ->and($porArticulo('34')->firstWhere('clave', 'ART34_PROF_MAESTRIA')->grado_origen)->toBeNull();
});

it('no hace nada si el reglamento 2025 no está cargado', function () {
    $this->seed(RequisitosServiciosCivil2025Seeder::class);

    expect(RequisitoReglamento::count())->toBe(0);
});
