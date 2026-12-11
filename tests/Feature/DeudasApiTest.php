<?php

use App\Models\ControlDeuda;
use App\Models\CuentaMilitar;
use App\Models\PersonaAscenso;
use App\Models\VerificarDeuda;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
    Storage::fake(VerificarDeuda::DISCO);

    $this->anio = 2026;
    $this->persona = PersonaAscenso::create(['persona_id' => 100, 'apellido_paterno' => 'Quispe', 'apellido_materno' => 'Mamani', 'nombres' => 'Juan', 'nombre_completo' => 'QUISPE MAMANI JUAN', 'ci' => '111', 'estado' => 'Activo', 'grado_descripcion' => 'CAP', 'grado_id' => 5]);
    $this->otra = PersonaAscenso::create(['persona_id' => 101, 'apellido_paterno' => 'Rojas', 'nombres' => 'Ana', 'nombre_completo' => 'ROJAS ANA', 'ci' => '222', 'estado' => 'Activo', 'grado_descripcion' => 'MAY', 'grado_id' => 4]);

    $this->minfin = ControlDeuda::create(['ctrl_cod' => 1, 'ctrl_descripcion' => 'MINISTERIO DE DEFENSA', 'ctrl_abreviatura' => 'MD', 'ctrl_anio' => 2026]);
    $this->logistica = ControlDeuda::create(['ctrl_cod' => 2, 'ctrl_descripcion' => 'LOGISTICA', 'ctrl_abreviatura' => 'LOG', 'ctrl_anio' => 2026]);
    $this->anterior = ControlDeuda::create(['ctrl_cod' => 3, 'ctrl_descripcion' => 'GESTION 2025', 'ctrl_abreviatura' => 'G25', 'ctrl_anio' => 2025]);

    // Un ADMIN_INSTITUCION atiende solo el Ministerio de Defensa.
    $this->institucion = usuarioConRol('admin_institucion');
    $this->minfin->usuarios()->attach($this->institucion->id);
});

function pdf(string $nombre = 'respaldo.pdf'): UploadedFile
{
    return UploadedFile::fake()->create($nombre, 100, 'application/pdf');
}

// ---------------------------------------------------------------------------------------------------------------------
// Controles de deuda
// ---------------------------------------------------------------------------------------------------------------------

it('el administrador crea, edita, da de baja y restaura controles; el código no se repite entre los vigentes', function () {
    Passport::actingAs(usuarioConRol('administrador'));
    $datos = ['ctrl_cod' => 20, 'ctrl_descripcion' => 'CORPORACION', 'ctrl_abreviatura' => 'COR', 'ctrl_anio' => 2026];

    $id = $this->postJson('/api-v1/control-deudas', $datos)->assertCreated()->assertJsonPath('data.ctrl_estado', 'Activo')->json('data.ctrl_id');
    $this->postJson('/api-v1/control-deudas', $datos)->assertUnprocessable()->assertJsonValidationErrors('ctrl_cod');
    $this->putJson("/api-v1/control-deudas/{$id}", ['ctrl_descripcion' => 'CORPORACION 2'] + $datos)->assertOk()->assertJsonPath('data.ctrl_descripcion', 'CORPORACION 2');

    $this->deleteJson("/api-v1/control-deudas/{$id}")->assertNoContent();
    $this->getJson('/api-v1/control-deudas?q=corporacion')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api-v1/control-deudas?q=corporacion&trashed=only')->assertOk()->assertJsonCount(1, 'data');

    $this->patchJson("/api-v1/control-deudas/{$id}/restore")->assertOk()->assertJsonPath('data.deleted_at', null);
});

it('el ADMIN_INSTITUCION solo ve sus controles y no puede crearlos ni modificarlos', function () {
    Passport::actingAs($this->institucion);

    $this->getJson('/api-v1/control-deudas')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.ctrl_cod', 1);
    $this->getJson("/api-v1/control-deudas/{$this->minfin->ctrl_id}")->assertOk();
    $this->getJson("/api-v1/control-deudas/{$this->logistica->ctrl_id}")->assertForbidden();
    $this->postJson('/api-v1/control-deudas', ['ctrl_cod' => 30, 'ctrl_descripcion' => 'X', 'ctrl_abreviatura' => 'X', 'ctrl_anio' => 2026])->assertForbidden();
    $this->putJson("/api-v1/control-deudas/{$this->minfin->ctrl_id}", [])->assertForbidden();
    $this->deleteJson("/api-v1/control-deudas/{$this->minfin->ctrl_id}")->assertForbidden();
    $this->getJson('/api-v1/control-deudas?trashed=with')->assertForbidden();
});

it('el militar no accede al catálogo de controles', function () {
    Passport::actingAs(usuarioConRol('militar'));

    $this->getJson('/api-v1/control-deudas')->assertForbidden();
});

it('asigna a un control solo usuarios con rol admin_institucion', function () {
    Passport::actingAs(usuarioConRol('administrador'));
    $otro = usuarioConRol('admin_institucion');
    $jefe = usuarioConRol('jefe_ascensos');

    $this->putJson("/api-v1/control-deudas/{$this->logistica->ctrl_id}/usuarios", ['user_ids' => [$otro->id]])
        ->assertOk()->assertJsonPath('data.usuarios.0.id', $otro->id);
    $this->putJson("/api-v1/control-deudas/{$this->logistica->ctrl_id}/usuarios", ['user_ids' => [$jefe->id]])
        ->assertUnprocessable()->assertJsonValidationErrors('user_ids.0');

    $this->putJson("/api-v1/control-deudas/{$this->logistica->ctrl_id}/usuarios", ['user_ids' => []])->assertOk()->assertJsonCount(0, 'data.usuarios');
});

// ---------------------------------------------------------------------------------------------------------------------
// Verificación de deudas
// ---------------------------------------------------------------------------------------------------------------------

it('muestra los controles que atiende con «Sin Observaciones» por defecto y con lo ya verificado', function () {
    Passport::actingAs($this->institucion);

    $this->getJson("/api-v1/verificar-deudas?persona_id=100&ver_anio={$this->anio}")
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.ctrl_id', $this->minfin->ctrl_id)->assertJsonPath('data.0.ver_estado', 'Sin Observaciones')->assertJsonPath('data.0.ver_id', null);

    VerificarDeuda::create(['persona_id' => 100, 'ctrl_id' => $this->minfin->ctrl_id, 'ver_anio' => $this->anio, 'ver_estado' => 'Con Observaciones', 'ver_observacion' => 'Debe cuotas']);

    $this->getJson("/api-v1/verificar-deudas?persona_id=100&ver_anio={$this->anio}")
        ->assertJsonPath('data.0.ver_estado', 'Con Observaciones')->assertJsonPath('data.0.ver_observacion', 'Debe cuotas');
    $this->getJson("/api-v1/verificar-deudas?persona_id=999&ver_anio={$this->anio}")->assertNotFound();
});

it('guarda una observación con su PDF y repetir el guardado no duplica', function () {
    Passport::actingAs($this->institucion);
    $cuerpo = ['persona_id' => 100, 'ver_anio' => $this->anio, 'verificaciones' => [['ctrl_id' => $this->minfin->ctrl_id, 'ver_estado' => 'Con Observaciones', 'ver_observacion' => 'Debe cuotas']]];

    $this->post('/api-v1/verificar-deudas', $cuerpo + ["documento_{$this->minfin->ctrl_id}" => pdf()], ['Accept' => 'application/json'])
        ->assertOk()->assertJsonPath('data.0.ver_estado', 'Con Observaciones')->assertJsonPath('data.0.tiene_documento', true)->assertJsonPath('data.0.control.ctrl_cod', 1);

    $verificacion = VerificarDeuda::firstOrFail();
    expect($verificacion->ver_usuario)->toBe($this->institucion->id);
    Storage::disk(VerificarDeuda::DISCO)->assertExists($verificacion->ver_documento);
    $primero = $verificacion->ver_documento;

    // Se vuelve a guardar con otro PDF: queda una sola fila y el PDF anterior se borra.
    $this->post('/api-v1/verificar-deudas', $cuerpo + ["documento_{$this->minfin->ctrl_id}" => pdf('nuevo.pdf')], ['Accept' => 'application/json'])->assertOk();

    expect(VerificarDeuda::count())->toBe(1);
    Storage::disk(VerificarDeuda::DISCO)->assertMissing($primero)->assertExists(VerificarDeuda::first()->ver_documento);

    // Pasa a «Sin Observaciones»: se limpian la observación y el PDF.
    $this->postJson('/api-v1/verificar-deudas', ['verificaciones' => [['ctrl_id' => $this->minfin->ctrl_id, 'ver_estado' => 'Sin Observaciones', 'ver_observacion' => 'ignorada']]] + $cuerpo)->assertOk();

    $verificacion = VerificarDeuda::first();
    expect($verificacion->ver_observacion)->toBeNull()->and($verificacion->ver_documento)->toBeNull()->and(Storage::disk(VerificarDeuda::DISCO)->allFiles())->toBe([]);
});

it('rechaza archivos que no son PDF y controles ajenos o de otra gestión, sin guardar nada', function () {
    Passport::actingAs($this->institucion);
    $base = ['persona_id' => 100, 'ver_anio' => $this->anio];

    $this->post('/api-v1/verificar-deudas', $base + ['verificaciones' => [['ctrl_id' => $this->minfin->ctrl_id, 'ver_estado' => 'Con Observaciones']], "documento_{$this->minfin->ctrl_id}" => UploadedFile::fake()->image('foto.png')],
        ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors("documento_{$this->minfin->ctrl_id}");

    // Un control que no tiene asignado.
    $this->postJson('/api-v1/verificar-deudas', $base + ['verificaciones' => [['ctrl_id' => $this->logistica->ctrl_id]]])->assertForbidden();

    // Un control de otra gestión (aunque lo tuviera asignado).
    $this->anterior->usuarios()->attach($this->institucion->id);
    $this->postJson('/api-v1/verificar-deudas', $base + ['verificaciones' => [['ctrl_id' => $this->anterior->ctrl_id]]])
        ->assertUnprocessable()->assertJsonValidationErrors('verificaciones.0.ctrl_id');

    // Todo o nada: una verificación válida seguida de una ajena no deja nada guardado.
    $this->postJson('/api-v1/verificar-deudas', $base + ['verificaciones' => [['ctrl_id' => $this->minfin->ctrl_id, 'ver_estado' => 'Con Observaciones'], ['ctrl_id' => $this->logistica->ctrl_id]]])->assertForbidden();

    expect(VerificarDeuda::count())->toBe(0);
});

it('el administrador verifica cualquier control activo; el militar no verifica', function () {
    Passport::actingAs(usuarioConRol('administrador'));
    $this->postJson('/api-v1/verificar-deudas', ['persona_id' => 100, 'ver_anio' => $this->anio, 'verificaciones' => [['ctrl_id' => $this->logistica->ctrl_id, 'ver_estado' => 'Con Observaciones']]])->assertOk();

    Passport::actingAs(usuarioConRol('militar'));
    $this->postJson('/api-v1/verificar-deudas', ['persona_id' => 100, 'ver_anio' => $this->anio, 'verificaciones' => [['ctrl_id' => $this->logistica->ctrl_id]]])->assertForbidden();
    $this->getJson('/api-v1/verificar-deudas?persona_id=100')->assertForbidden();
});

it('da de baja y restaura una verificación, y lista las eliminadas', function () {
    $verificacion = VerificarDeuda::create(['persona_id' => 100, 'ctrl_id' => $this->minfin->ctrl_id, 'ver_anio' => $this->anio, 'ver_estado' => 'Con Observaciones']);
    $ajena = VerificarDeuda::create(['persona_id' => 100, 'ctrl_id' => $this->logistica->ctrl_id, 'ver_anio' => $this->anio, 'ver_estado' => 'Con Observaciones']);
    Passport::actingAs($this->institucion);

    $this->deleteJson("/api-v1/verificar-deudas/{$ajena->ver_id}")->assertForbidden();
    $this->deleteJson("/api-v1/verificar-deudas/{$verificacion->ver_id}")->assertNoContent();
    $this->getJson('/api-v1/verificar-deudas/eliminadas')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.ver_id', $verificacion->ver_id);
    $this->patchJson("/api-v1/verificar-deudas/{$verificacion->ver_id}/restore")->assertOk();
    $this->getJson("/api-v1/verificar-deudas/{$verificacion->ver_id}")->assertOk()->assertJsonPath('data.persona.persona_id', 100);
    expect(VerificarDeuda::onlyTrashed()->count())->toBe(0);
});

it('descarga el PDF quien atiende el control y el militar dueño, nadie más', function () {
    Storage::disk(VerificarDeuda::DISCO)->put('verificar_deudas/prueba.pdf', '%PDF-1.4 prueba');
    $verificacion = VerificarDeuda::create(['persona_id' => 100, 'ctrl_id' => $this->minfin->ctrl_id, 'ver_anio' => $this->anio, 'ver_estado' => 'Con Observaciones', 'ver_documento' => 'verificar_deudas/prueba.pdf']);
    $url = "/api-v1/verificar-deudas/{$verificacion->ver_id}/documento";

    Passport::actingAs($this->institucion);
    $this->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');

    Passport::actingAs(usuarioConRol('admin_institucion')); // otra institución, sin ese control
    $this->getJson($url)->assertForbidden();

    $dueno = usuarioConRol('militar');
    CuentaMilitar::create(['user_id' => $dueno->id, 'persona_id' => 100]);
    Passport::actingAs($dueno);
    $this->get($url)->assertOk();

    $otro = usuarioConRol('militar');
    CuentaMilitar::create(['user_id' => $otro->id, 'persona_id' => 101]);
    Passport::actingAs($otro);
    $this->getJson($url)->assertForbidden();
});

// ---------------------------------------------------------------------------------------------------------------------
// Consulta de deudas
// ---------------------------------------------------------------------------------------------------------------------

it('el militar ve solo su propia persona, aunque envíe filtros', function () {
    VerificarDeuda::create(['persona_id' => 100, 'ctrl_id' => $this->logistica->ctrl_id, 'ver_anio' => $this->anio, 'ver_estado' => 'Con Observaciones', 'ver_observacion' => 'Debe']);
    $militar = usuarioConRol('militar');
    CuentaMilitar::create(['user_id' => $militar->id, 'persona_id' => 100]);
    Passport::actingAs($militar);

    $this->getJson("/api-v1/consultar-deudas?ver_anio={$this->anio}&paterno=Rojas")
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.persona_id', 100)->assertJsonPath('data.0.con_observaciones', 1)
        ->assertJsonCount(2, 'data.0.deudas') // los dos controles de 2026; el de 2025 no aplica
        ->assertJsonPath('data.0.deudas.1.ver_estado', 'Con Observaciones');
});

it('el militar sin persona asociada no puede consultar', function () {
    Passport::actingAs(usuarioConRol('militar'));

    $this->getJson('/api-v1/consultar-deudas')->assertForbidden();
});

it('el ADMIN_INSTITUCION busca personas y ve solo los controles que atiende', function () {
    VerificarDeuda::create(['persona_id' => 101, 'ctrl_id' => $this->minfin->ctrl_id, 'ver_anio' => $this->anio, 'ver_estado' => 'Con Observaciones']);
    Passport::actingAs($this->institucion);

    $this->getJson('/api-v1/consultar-deudas?paterno=roj')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.persona_id', 101)
        ->assertJsonCount(1, 'data.0.deudas')->assertJsonPath('data.0.deudas.0.ctrl_id', $this->minfin->ctrl_id)->assertJsonPath('data.0.con_observaciones', 1);

    $this->getJson('/api-v1/consultar-deudas')->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('data.0.persona_id', 101); // MAY (grado 4) antes que CAP (grado 5)
});

it('quien no tiene el permiso de consulta no consulta', function () {
    Passport::actingAs(usuarioConRol('operador'));

    $this->getJson('/api-v1/consultar-deudas')->assertForbidden();
});
