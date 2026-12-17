<?php

use App\Models\Reglamento;
use Database\Seeders\CatalogoPersonalSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\Reglamento2025Seeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class, CatalogoPersonalSeeder::class, Reglamento2025Seeder::class]);
    $this->reglamento = Reglamento::where('regl_anio', 2025)->first();
    $this->url = "/api-v1/reglamentos/{$this->reglamento->id}/requisitos-por-grado";
});

it('entrega el catálogo de escalafones con sus grados', function () {
    Passport::actingAs(usuarioConRol('jefe_ascensos'));

    $escalafones = collect($this->getJson('/api-v1/escalafones')->assertOk()->json('data'));

    expect($escalafones->pluck('id')->all())->toBe([2, 3, 5, 6, 7, 8])
        ->and($escalafones->firstWhere('id', 6)['grados'])->toHaveCount(5)
        ->and($escalafones->firstWhere('id', 5)['reglas_escalafon_id'])->toBe(3);
});

it('un Capitán de Oficiales de Armas: tiempo en el grado, generales y los específicos de Capitán a Mayor', function () {
    Passport::actingAs(usuarioConRol('jefe_ascensos'));

    $datos = $this->getJson("{$this->url}?escalafon_id=2&grado_id=8")->assertOk()->json('data');
    $requisitos = collect($datos['requisitos']);

    expect($datos['grado_destino']['nombre'])->toBe('Mayor')
        ->and($datos['reglas_de'])->toBeNull()
        ->and($datos['tiempo']['tabla'])->toBe('Tabla 2')
        ->and($requisitos->where('tipo', 'especifico')->count())->toBe(21)
        ->and($requisitos->where('tipo', 'especifico')->pluck('grado_origen')->unique()->all())->toBe(['Capitán'])
        ->and($requisitos->whereIn('tipo', ['basico', 'ascenso'])->count())->toBe(29)
        // Primero los básicos, luego los de ascenso y al final los específicos.
        ->and($requisitos->pluck('tipo')->unique()->values()->all())->toBe(['basico', 'ascenso', 'especifico']);
});

it('el mismo grado en Oficiales de Servicios usa las reglas de Servicios', function () {
    Passport::actingAs(usuarioConRol('jefe_ascensos'));

    $datos = $this->getJson("{$this->url}?escalafon_id=6&grado_id=8")->assertOk()->json('data');

    expect(collect($datos['requisitos'])->where('tipo', 'especifico')->count())->toBe(4)
        ->and(collect($datos['requisitos'])->where('tipo', 'especifico')->pluck('escalafon')->unique()->all())->toBe(['servicios'])
        ->and($datos['tiempo']['tabla'])->toBe('Tabla 4');
});

it('un Músico se consulta con las reglas de Suboficiales y Sargentos de Armas', function () {
    Passport::actingAs(usuarioConRol('jefe_ascensos'));

    $musico = $this->getJson("{$this->url}?escalafon_id=5&grado_id=18")->assertOk()->json('data');
    $armas = $this->getJson("{$this->url}?escalafon_id=3&grado_id=18")->assertOk()->json('data');

    expect($musico['reglas_de']['id'])->toBe(3)
        ->and(collect($musico['requisitos'])->pluck('id')->all())->toBe(collect($armas['requisitos'])->pluck('id')->all())
        ->and($musico['grado_destino']['nombre'])->toBe('Sargento Segundo')
        ->and($musico['tiempo']['grado'])->toBe('Sargento Inicial');
});

it('un civil recibe los específicos de su subescalafón', function () {
    Passport::actingAs(usuarioConRol('jefe_ascensos'));

    $datos = $this->getJson("{$this->url}?escalafon_id=8&grado_id=35")->assertOk()->json('data');
    $especificos = collect($datos['requisitos'])->where('tipo', 'especifico');

    expect($especificos->pluck('categoria')->unique()->all())->toBe(['Sub escalafón Profesional'])
        ->and($especificos->count())->toBe(3)
        ->and($datos['grado_destino'])->toBeNull()
        ->and($datos['tiempo']['grado'])->toBe('Profesional II');
});

it('rechaza un grado que no es de ese escalafón', function () {
    Passport::actingAs(usuarioConRol('jefe_ascensos'));

    $this->getJson("{$this->url}?escalafon_id=6&grado_id=5")->assertUnprocessable()->assertJsonValidationErrors('grado_id');
    $this->getJson($this->url)->assertUnprocessable()->assertJsonValidationErrors(['escalafon_id', 'grado_id']);
});

it('solo consultan quienes tienen el permiso', function () {
    Passport::actingAs(usuarioConRol('militar'));

    $this->getJson('/api-v1/escalafones')->assertForbidden();
    $this->getJson("{$this->url}?escalafon_id=2&grado_id=8")->assertForbidden();
});
