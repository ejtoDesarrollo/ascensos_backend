<?php

use App\Models\MenuItem;
use App\Models\Reglamento;
use App\Models\ReglamentoSeccion;
use Database\Seeders\MenuReglamentoSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);

    $this->reglamento = Reglamento::create(['regl_anio' => 2025, 'regl_codigoreglto' => 'R-EB-DB-0005', 'regl_nombre' => 'Prueba', 'origen' => 'texto']);
    $crear = fn (array $datos) => ReglamentoSeccion::create(['reglamento_id' => $this->reglamento->id, 'pagina_fin' => $datos['pagina_inicio']] + $datos);

    $libro = $crear(['tipo' => 'libro', 'numero' => 'I', 'titulo' => 'GENERALIDADES', 'pagina_inicio' => 20, 'orden' => 1]);
    $titulo = $crear(['parent_id' => $libro->id, 'tipo' => 'titulo', 'numero' => 'II', 'titulo' => 'CONSIDERACIONES GENERALES', 'pagina_inicio' => 21, 'orden' => 2]);
    $this->capitulo = $crear(['parent_id' => $titulo->id, 'tipo' => 'capitulo', 'numero' => 'I', 'titulo' => 'BASES LEGALES', 'pagina_inicio' => 21, 'orden' => 3]);
    $this->articulo = $crear(['parent_id' => $this->capitulo->id, 'tipo' => 'articulo', 'numero' => '4', 'titulo' => 'BASES LEGALES', 'texto' => 'Las bases legales son:', 'pagina_inicio' => 21, 'orden' => 4]);
    $crear(['parent_id' => $this->capitulo->id, 'tipo' => 'articulo', 'numero' => '5', 'titulo' => 'PRINCIPIOS', 'texto' => 'Se aplican los principios.', 'pagina_inicio' => 22, 'orden' => 5]);
    $crear(['tipo' => 'anexo', 'numero' => 'C', 'titulo' => 'EVALUACIÓN FÍSICA MILITAR', 'pagina_inicio' => 168, 'orden' => 6]);
});

it('arma el grupo Reglamento con la consulta, los requisitos, los capítulos y los anexos, y se puede repetir', function () {
    $this->seed(MenuReglamentoSeeder::class);
    $this->seed(MenuReglamentoSeeder::class);

    $grupo = MenuItem::whereNull('parent_id')->where('label', 'Reglamento')->with('allActiveChildren')->sole();
    expect($grupo->roles->pluck('name')->sort()->values()->all())->toBe(['SuperAdmin', 'administrador', 'jefe_ascensos'])
        ->and($grupo->allActiveChildren->pluck('label')->all())->toBe(['Consulta y búsqueda', 'Requisitos y tiempos de servicio', 'Reglamento 2025']);

    $raiz = $grupo->allActiveChildren->last();
    expect($raiz->allActiveChildren->pluck('label')->all())->toBe(['Libro I — Generalidades', 'Anexo C — Evaluación física militar']);

    $libro = $raiz->allActiveChildren->first();
    expect($libro->allActiveChildren->pluck('label')->all())->toBe(['Tít. II · Cap. I — Bases legales'])
        ->and($libro->allActiveChildren->first()->url)->toBe('/ascensos/reglamentos?anio=2025&tipo=capitulo&numero=I&pagina=21')
        ->and($raiz->allActiveChildren->last()->url)->toBe('/ascensos/reglamentos?anio=2025&tipo=anexo&numero=C&pagina=168')
        ->and(MenuItem::where('label', 'Reglamento')->count())->toBe(1)
        ->and(MenuItem::where('label', 'Consulta y búsqueda')->count())->toBe(1);
});

it('el menú del usuario trae el grupo Reglamento y ya no tiene los enlaces sueltos en Proceso de ascensos', function () {
    $this->seed(MenuReglamentoSeeder::class);
    Passport::actingAs(usuarioConRol('jefe_ascensos'));

    $menu = collect($this->getJson('/api-v1/auth/menu')->assertOk()->json('data'));
    expect($menu->pluck('label')->all())->toContain('Reglamento')
        ->and($menu->firstWhere('label', 'Reglamento')['children'][0]['label'])->toBe('Consulta y búsqueda');
});

it('entrega un capítulo con todos sus artículos y su texto', function () {
    Passport::actingAs(usuarioConRol('jefe_ascensos'));

    $respuesta = $this->getJson("/api-v1/reglamentos/{$this->reglamento->id}/secciones/{$this->capitulo->id}/contenido")->assertOk()->assertJsonCount(3, 'data');

    expect(collect($respuesta->json('data'))->pluck('numero')->all())->toBe(['I', '4', '5'])
        ->and($respuesta->json('data.1.texto'))->toBe('Las bases legales son:');

    $this->getJson("/api-v1/reglamentos/{$this->reglamento->id}/secciones/999999/contenido")->assertNotFound();

    Passport::actingAs(usuarioConRol('militar'));
    $this->getJson("/api-v1/reglamentos/{$this->reglamento->id}/secciones/{$this->capitulo->id}/contenido")->assertForbidden();
});
