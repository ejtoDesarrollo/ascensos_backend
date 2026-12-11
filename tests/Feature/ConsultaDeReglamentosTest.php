<?php

use App\Models\Reglamento;
use App\Models\ReglamentoSeccion;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);

    $this->reglamento = Reglamento::create(['regl_anio' => 2025, 'regl_codigoreglto' => 'R-EB-DB-0005', 'regl_nombre' => 'Reglamento de prueba', 'origen' => 'texto']);
    $this->capitulo = ReglamentoSeccion::create(['reglamento_id' => $this->reglamento->id, 'tipo' => 'capitulo', 'numero' => 'I', 'titulo' => 'BASES', 'pagina_inicio' => 5, 'pagina_fin' => 7, 'orden' => 1]);
    $this->articulo = ReglamentoSeccion::create([
        'reglamento_id' => $this->reglamento->id, 'parent_id' => $this->capitulo->id, 'tipo' => 'articulo', 'numero' => '24', 'titulo' => 'REQUISITOS BÁSICOS',
        'texto' => 'Contar con un promedio igual o superior a setenta y un (71) puntos en las Fojas de Concepto.', 'pagina_inicio' => 6, 'pagina_fin' => 6, 'orden' => 2,
    ]);
    $this->jefe = usuarioConRol('jefe_ascensos');
});

it('lista los reglamentos con su cantidad de páginas y artículos', function () {
    Passport::actingAs($this->jefe);
    $this->reglamento->paginas()->create(['pagina' => 1, 'texto' => 'x']);

    $this->getJson('/api-v1/reglamentos')->assertOk()
        ->assertJsonPath('data.0.anio', 2025)->assertJsonPath('data.0.codigo', 'R-EB-DB-0005')
        ->assertJsonPath('data.0.paginas', 1)->assertJsonPath('data.0.articulos', 1);
});

it('entrega la estructura sin el texto y la sección con su texto y su padre', function () {
    Passport::actingAs($this->jefe);

    $estructura = $this->getJson("/api-v1/reglamentos/{$this->reglamento->id}/estructura")->assertOk()->assertJsonCount(2, 'data');
    expect($estructura->json('data.1'))->not->toHaveKey('texto')
        ->and($estructura->json('data.1.parent_id'))->toBe($this->capitulo->id);

    $this->getJson("/api-v1/reglamentos/{$this->reglamento->id}/secciones/{$this->articulo->id}")->assertOk()
        ->assertJsonPath('data.numero', '24')->assertJsonPath('data.texto', fn (string $t) => str_contains($t, 'Fojas de Concepto'))
        ->assertJsonPath('data.padre.titulo', 'BASES');
});

it('no entrega una sección que pertenece a otro reglamento', function () {
    Passport::actingAs($this->jefe);
    $otro = Reglamento::create(['regl_anio' => 2019, 'regl_codigoreglto' => 'RA-01-56', 'regl_nombre' => 'Otro', 'origen' => 'ocr']);

    $this->getJson("/api-v1/reglamentos/{$otro->id}/secciones/{$this->articulo->id}")->assertNotFound();
});

it('busca en el título y en el texto y devuelve un fragmento sin el texto completo', function () {
    Passport::actingAs($this->jefe);

    $respuesta = $this->getJson("/api-v1/reglamentos/{$this->reglamento->id}/buscar?q=fojas")->assertOk()->assertJsonCount(1, 'data');
    expect($respuesta->json('data.0.fragmento'))->toContain('Fojas de Concepto')
        ->and($respuesta->json('data.0'))->not->toHaveKey('texto');

    $this->getJson("/api-v1/reglamentos/{$this->reglamento->id}/buscar?q=requisitos")->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api-v1/reglamentos/{$this->reglamento->id}/buscar?q=inexistente")->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api-v1/reglamentos/{$this->reglamento->id}/buscar?q=ab")->assertUnprocessable();
});

it('solo consultan el reglamento quienes tienen el permiso', function () {
    Passport::actingAs(usuarioConRol('militar'));

    $this->getJson('/api-v1/reglamentos')->assertForbidden();
    $this->getJson("/api-v1/reglamentos/{$this->reglamento->id}/estructura")->assertForbidden();
    $this->getJson("/api-v1/reglamentos/{$this->reglamento->id}/buscar?q=fojas")->assertForbidden();
});
