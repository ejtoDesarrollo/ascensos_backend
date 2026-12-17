<?php

use App\Models\Escalafon;
use App\Models\Grado;
use App\Models\Reglamento;
use App\Models\RequisitoReglamento;
use App\Models\TiempoServicio;
use App\Services\VinculadorDeCatalogo;
use Database\Seeders\CatalogoPersonalSeeder;
use Database\Seeders\Reglamento2025Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('carga el catálogo con los identificadores del personal', function () {
    $this->seed(CatalogoPersonalSeeder::class);

    expect(Escalafon::orderBy('id')->pluck('id')->all())->toBe([2, 3, 5, 6, 7, 8])
        ->and(Grado::count())->toBe(38)
        ->and(Grado::find(8)->grad_abreviatura)->toBe('CAP.')
        ->and(Grado::find(11)->grad_descripcion)->toBe('Suboficial Maestre')
        // Un grado en varios escalafones.
        ->and(Grado::find(8)->escalafones()->orderBy('id')->pluck('id')->all())->toBe([2, 6])
        ->and(Grado::find(11)->escalafones()->orderBy('id')->pluck('id')->all())->toBe([3, 5])
        // Músicos usa las reglas de Suboficiales y Sargentos de Armas.
        ->and(Escalafon::find(5)->escalafonDeReglas())->toBe(3)
        ->and(Escalafon::find(3)->escalafonDeReglas())->toBe(3)
        ->and(Grado::find(35)->subescalafon->selon_nombre)->toBe('Sub escalafón Profesional')
        ->and(Grado::find(8)->subescalafon_id)->toBeNull();

    // Se puede repetir, y las secuencias siguen después de los ids fijados.
    $this->seed(CatalogoPersonalSeeder::class);
    expect(Grado::count())->toBe(38)
        ->and(Escalafon::create(['elon_nombre' => 'NUEVO', 'elon_abreviatura' => 'NN.'])->id)->toBe(9);
});

it('vincula todas las reglas y tiempos del reglamento 2025 sin faltantes', function () {
    $this->seed([CatalogoPersonalSeeder::class, Reglamento2025Seeder::class]);

    $resultado = app(VinculadorDeCatalogo::class)->vincular(Reglamento::where('regl_anio', 2025)->first());

    expect($resultado)->toMatchArray(['requisitos' => 301, 'tiempos' => 47, 'faltantes' => []])
        // Las de un escalafón lo tienen; las generales (sin escalafón) siguen sin él.
        ->and(RequisitoReglamento::whereNotNull('escalafon')->whereNull('escalafon_id')->count())->toBe(0)
        ->and(RequisitoReglamento::whereNull('escalafon')->whereNotNull('escalafon_id')->count())->toBe(0)
        ->and(RequisitoReglamento::whereNotNull('grado_destino')->whereNull('grado_destino_id')->count())->toBe(0)
        ->and(RequisitoReglamento::whereNotNull('grado_origen')->whereNull('grado_origen_id')->count())->toBe(0)
        ->and(TiempoServicio::whereNull('escalafon_id')->orWhereNull('grado_id')->count())->toBe(0);

    // Capitán a Mayor: Oficiales de Armas (2) y de Servicios (6), con los mismos ids de grado.
    $capitanAMayor = RequisitoReglamento::where('grado_origen', 'Capitán')->get()->groupBy('escalafon');
    expect($capitanAMayor['armas']->pluck('escalafon_id')->unique()->all())->toBe([2])
        ->and($capitanAMayor['servicios']->pluck('escalafon_id')->unique()->all())->toBe([6])
        ->and($capitanAMayor->flatten()->pluck('grado_origen_id')->unique()->all())->toBe([8])
        ->and($capitanAMayor->flatten()->pluck('grado_destino_id')->unique()->all())->toBe([7]);

    // Suboficiales y sargentos de Armas: escalafón 3; los civiles van por subescalafón.
    expect(RequisitoReglamento::where('escalafon', 'armas')->where('grado_destino', 'Sargento Inicial')->value('escalafon_id'))->toBe(3)
        ->and(RequisitoReglamento::where('escalafon', 'civil')->whereNull('subescalafon_id')->count())->toBe(0)
        ->and(RequisitoReglamento::where('escalafon', 'civil')->pluck('escalafon_id')->unique()->all())->toBe([8]);
});

it('el seeder del reglamento deja las reglas vinculadas si el catálogo ya está', function () {
    $this->seed([CatalogoPersonalSeeder::class, Reglamento2025Seeder::class]);

    expect(RequisitoReglamento::whereNotNull('escalafon_id')->count())->toBe(272)
        ->and(TiempoServicio::whereNotNull('grado_id')->count())->toBe(47);
});

it('lista lo que no tiene correspondencia en vez de adivinar', function () {
    $this->seed([CatalogoPersonalSeeder::class, Reglamento2025Seeder::class]);
    RequisitoReglamento::where('grado_destino', 'Mayor')->where('escalafon', 'armas')->first()->update(['grado_destino' => 'Mayor General']);

    $resultado = app(VinculadorDeCatalogo::class)->vincular(Reglamento::where('regl_anio', 2025)->first());

    expect($resultado['faltantes'])->toHaveCount(1)
        ->and($resultado['faltantes'][0])->toContain('«Mayor General» no está en el catálogo');
});

it('no toca un reglamento cerrado', function () {
    $this->seed([CatalogoPersonalSeeder::class, Reglamento2025Seeder::class]);
    $reglamento = Reglamento::where('regl_anio', 2025)->first();
    $reglamento->update(['estado_version' => 'cerrada']);

    $this->artisan('reglamentos:vincular-catalogo', ['anio' => 2025])->assertFailed();
});
