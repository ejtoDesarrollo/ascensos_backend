<?php

use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\Passport;
use Tests\Fixtures\Estacion;
use Tests\Fixtures\Fruta;

uses(RefreshDatabase::class);

/*
 * El startup no trae catálogos propios: aquí se registran dos de prueba (frutas y estaciones) con sus tablas.
 */
beforeEach(function () {
    config(['catalogos' => ['frutas' => Fruta::class, 'estaciones' => Estacion::class]]);

    Schema::create('estaciones', function (Blueprint $table): void {
        $table->id();
        $table->catalogo();
    });
    Schema::create('frutas', function (Blueprint $table): void {
        $table->id();
        $table->catalogo();
        $table->string('color', 30)->nullable();
        $table->foreignId('estacion_id')->nullable()->constrained('estaciones');
    });
    Schema::create('jugos', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('fruta_id')->constrained('frutas');
        $table->softDeletes();
    });

    Route::middleware(['api', 'auth:api'])->prefix('api-v1')->group(base_path('routes/catalogos.php'));
    app('router')->getRoutes()->refreshNameLookups();

    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
});

it('crea los permisos de cada catálogo registrado y se los da al administrador', function () {
    $administrador = usuarioConRol('administrador');
    $operador = usuarioConRol('operador');

    expect($administrador->hasPermissionTo('frutas.create', 'api'))->toBeTrue()
        ->and($administrador->hasPermissionTo('estaciones.delete', 'api'))->toBeTrue()
        ->and($operador->hasPermissionTo('frutas.index', 'api'))->toBeFalse();
});

it('lista ordenado por nombre por defecto, con filtros y paginación', function () {
    Fruta::factory()->create(['nombre' => 'PERA']);
    Fruta::factory()->create(['nombre' => 'MANZANA']);
    Fruta::factory()->inactivo()->create(['nombre' => 'NARANJA']);
    Passport::actingAs(usuarioConRol('administrador'));

    $this->getJson('/api-v1/frutas')->assertOk()->assertJsonPath('data.*.nombre', ['MANZANA', 'NARANJA', 'PERA']);
    $this->getJson('/api-v1/frutas?filter[nombre]=ana')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nombre', 'MANZANA');
    $this->getJson('/api-v1/frutas?filter[activo]=1')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api-v1/frutas?filter[activo]=false')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nombre', 'NARANJA');
    $this->getJson('/api-v1/frutas?perPage=2')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 3);
});

it('crea, edita y elimina, con las columnas propias y la auditoría', function () {
    $ana = usuarioConRol('administrador');
    Passport::actingAs($ana);

    $id = $this->postJson('/api-v1/frutas', ['nombre' => 'UVA', 'color' => 'morado'])
        ->assertCreated()
        ->assertJsonPath('data.color', 'morado')
        ->assertJsonPath('data.activo', true)
        ->json('data.id');

    $this->putJson("/api-v1/frutas/{$id}", ['activo' => false])->assertOk()->assertJsonPath('data.activo', false);
    $this->deleteJson("/api-v1/frutas/{$id}")->assertNoContent();

    expect(Fruta::find($id))->toBeNull()
        ->and(Fruta::withTrashed()->find($id))->created_by->toBe($ana->id)->updated_by->toBe($ana->id)->deleted_by->toBe($ana->id);
});

it('valida los datos y las columnas propias', function () {
    Passport::actingAs(usuarioConRol('administrador'));

    $this->postJson('/api-v1/frutas', [])->assertUnprocessable()->assertJsonValidationErrors('nombre');
    $this->postJson('/api-v1/frutas', ['nombre' => 'X', 'color' => str_repeat('a', 31)])->assertUnprocessable()->assertJsonValidationErrors('color');
    $this->postJson('/api-v1/frutas', ['nombre' => 'X', 'activo' => 'quizá'])->assertUnprocessable()->assertJsonValidationErrors('activo');
});

it('no elimina un registro en uso ni un catálogo marcado como fijo', function () {
    Passport::actingAs(usuarioConRol('administrador'));
    $fruta = Fruta::factory()->create(['nombre' => 'PERA']);
    DB::table('jugos')->insert(['fruta_id' => $fruta->id]);
    $estacion = Estacion::factory()->create();

    $this->deleteJson("/api-v1/frutas/{$fruta->id}")->assertStatus(409)->assertJsonPath('message', fn (string $m) => str_contains($m, 'PERA'));
    $this->deleteJson("/api-v1/estaciones/{$estacion->id}")->assertStatus(409);

    expect(Fruta::find($fruta->id))->not->toBeNull();
});

it('exige autenticación y el permiso de cada acción', function () {
    $fruta = Fruta::factory()->create();

    $this->getJson('/api-v1/frutas')->assertUnauthorized();

    Passport::actingAs(usuarioConRol('operador'));
    $this->getJson('/api-v1/frutas')->assertForbidden();
    $this->postJson('/api-v1/frutas', ['nombre' => 'NUEVA'])->assertForbidden();
    $this->putJson("/api-v1/frutas/{$fruta->id}", ['nombre' => 'OTRA'])->assertForbidden();
    $this->deleteJson("/api-v1/frutas/{$fruta->id}")->assertForbidden();
});

it('muestra la relación propia a otro catálogo solo cuando se pide con included', function () {
    $verano = Estacion::factory()->create(['nombre' => 'VERANO']);
    $fruta = Fruta::factory()->create(['estacion_id' => $verano->id]);
    Passport::actingAs(usuarioConRol('administrador'));

    $this->getJson("/api-v1/frutas/{$fruta->id}")->assertOk()
        ->assertJsonPath('data.estacion_id', $verano->id)
        ->assertJsonMissingPath('data.estacion.nombre');

    $this->getJson('/api-v1/frutas?included=estacion')->assertOk()
        ->assertJsonPath('data.0.estacion.nombre', 'VERANO');

    $this->postJson('/api-v1/frutas', ['nombre' => 'X', 'estacion_id' => 9999])->assertUnprocessable()->assertJsonValidationErrors('estacion_id');
});
