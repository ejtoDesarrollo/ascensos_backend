<?php

use App\Models\Reglamento;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RequisitosBasicos2025Seeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TiemposServicio2025Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);

    $this->reglamento = Reglamento::create(['regl_anio' => 2025, 'regl_codigoreglto' => 'R-EB-DB-0005', 'regl_nombre' => 'Prueba', 'origen' => 'texto']);
    $this->reglamento->secciones()->create(['tipo' => 'articulo', 'numero' => '24', 'titulo' => 'REQUISITOS BÁSICOS', 'pagina_inicio' => 35, 'pagina_fin' => 38, 'orden' => 1]);
    $this->seed([RequisitosBasicos2025Seeder::class, TiemposServicio2025Seeder::class]);
});

it('entrega los requisitos del reglamento con su artículo, parámetros y observaciones', function () {
    Passport::actingAs(usuarioConRol('jefe_ascensos'));

    $respuesta = $this->getJson("/api-v1/reglamentos/{$this->reglamento->id}/requisitos")->assertOk()->assertJsonCount(15, 'data');

    $medico = collect($respuesta->json('data'))->firstWhere('clave', 'CERT_MEDICO');
    expect($medico['tipo'])->toBe('basico')
        ->and($medico['vigencia_dias'])->toBe(30)
        ->and($medico['articulo'])->toMatchArray(['numero' => '24', 'pagina' => 35])
        ->and($medico['descripcion'])->toContain('Médico Operativo');

    $fisica = collect($respuesta->json('data'))->firstWhere('clave', 'EVALUACION_FISICA');
    expect($fisica['nota'])->toContain('instancia competente');
});

it('entrega los tiempos de servicio del reglamento', function () {
    Passport::actingAs(usuarioConRol('jefe_ascensos'));

    $respuesta = $this->getJson("/api-v1/reglamentos/{$this->reglamento->id}/tiempos-servicio")->assertOk()->assertJsonCount(47, 'data');

    $brigada = collect($respuesta->json('data'))->firstWhere('grado', 'General de Brigada');
    expect($brigada['anios'])->toBeNull()
        ->and($brigada['condicion'])->toBe('Conforme a necesidades institucionales');
});

it('solo consultan los requisitos y los tiempos quienes tienen el permiso', function () {
    Passport::actingAs(usuarioConRol('militar'));

    $this->getJson("/api-v1/reglamentos/{$this->reglamento->id}/requisitos")->assertForbidden();
    $this->getJson("/api-v1/reglamentos/{$this->reglamento->id}/tiempos-servicio")->assertForbidden();
});
