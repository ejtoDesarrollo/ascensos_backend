<?php

use App\Models\AscensoResultado;
use App\Models\PersonaAscenso;
use App\Models\ProyeccionAscenso;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);

    $this->quispe = PersonaAscenso::create(['persona_id' => 100, 'apellido_paterno' => 'Quispe', 'nombres' => 'Juan', 'nombre_completo' => 'QUISPE MAMANI JUAN', 'ci' => '111', 'estado' => 'Activo', 'grado_id' => 5, 'grado_descripcion' => 'CAP', 'especialidad_descripcion' => 'INFANTERIA']);
    $this->rojas = PersonaAscenso::create(['persona_id' => 101, 'apellido_paterno' => 'Rojas', 'nombres' => 'Ana', 'nombre_completo' => 'ROJAS ANA', 'ci' => '222', 'estado' => 'Activo', 'grado_id' => 4, 'grado_descripcion' => 'MAY', 'especialidad_descripcion' => 'INGENIERIA']);
    PersonaAscenso::create(['persona_id' => 102, 'apellido_paterno' => 'Vega', 'nombres' => 'Luis', 'nombre_completo' => 'VEGA LUIS', 'ci' => '333', 'estado' => 'Activo', 'grado_id' => 3, 'grado_descripcion' => 'TCNL']);
    $this->jefe = usuarioConRol('jefe_ascensos');
});

// ---------------------------------------------------------------------------------------------------------------------
// Proyección
// ---------------------------------------------------------------------------------------------------------------------

it('el jefe de ascensos agrega, cambia de estado, quita y restaura personas de la proyección', function () {
    Passport::actingAs($this->jefe);

    $id = $this->postJson('/api-v1/proyecciones', ['persona_id' => 100, 'gestion' => 2027])
        ->assertCreated()->assertJsonPath('data.estado', 'postulante')->assertJsonPath('data.persona.nombre_completo', 'QUISPE MAMANI JUAN')->json('data.id');

    $this->putJson("/api-v1/proyecciones/{$id}", ['gestion' => 2027, 'estado' => 'proceso'])->assertOk()->assertJsonPath('data.estado', 'proceso');

    $this->deleteJson("/api-v1/proyecciones/{$id}")->assertNoContent();
    $this->getJson('/api-v1/proyecciones')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api-v1/proyecciones?trashed=only')->assertOk()->assertJsonCount(1, 'data');

    $this->patchJson("/api-v1/proyecciones/{$id}/restore")->assertOk()->assertJsonPath('data.deleted_at', null);
});

it('no repite a la misma persona en la misma gestión ni acepta personas o estados inexistentes', function () {
    Passport::actingAs($this->jefe);
    $id = $this->postJson('/api-v1/proyecciones', ['persona_id' => 100, 'gestion' => 2027])->assertCreated()->json('data.id');

    $this->postJson('/api-v1/proyecciones', ['persona_id' => 100, 'gestion' => 2027])->assertUnprocessable()->assertJsonValidationErrors('persona_id');
    $this->postJson('/api-v1/proyecciones', ['persona_id' => 100, 'gestion' => 2028])->assertCreated();
    $this->postJson('/api-v1/proyecciones', ['persona_id' => 999, 'gestion' => 2027])->assertUnprocessable()->assertJsonValidationErrors('persona_id');
    $this->putJson("/api-v1/proyecciones/{$id}", ['gestion' => 2028])->assertUnprocessable()->assertJsonValidationErrors('gestion');
    $this->putJson("/api-v1/proyecciones/{$id}", ['gestion' => 2027, 'estado' => 'ascendido'])->assertUnprocessable()->assertJsonValidationErrors('estado');
    $this->putJson("/api-v1/proyecciones/{$id}", ['persona_id' => 101, 'gestion' => 2027])->assertUnprocessable()->assertJsonValidationErrors('persona_id');
});

it('filtra por gestión, estado y texto, y lista las gestiones con proyección', function () {
    ProyeccionAscenso::create(['persona_id' => 100, 'gestion' => 2027, 'estado' => 'postulante']);
    ProyeccionAscenso::create(['persona_id' => 101, 'gestion' => 2027, 'estado' => 'proceso']);
    ProyeccionAscenso::create(['persona_id' => 100, 'gestion' => 2026, 'estado' => 'convocado']);
    ProyeccionAscenso::create(['persona_id' => 101, 'gestion' => null, 'estado' => 'postulante']);
    Passport::actingAs($this->jefe);

    $this->getJson('/api-v1/proyecciones?gestion=2027')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api-v1/proyecciones?gestion=2027&estado=proceso')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.persona_id', 101);
    $this->getJson('/api-v1/proyecciones?q=infanteria')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api-v1/proyecciones?q=222&perPage=10')->assertOk()->assertJsonPath('meta.total', 2);
    $this->getJson('/api-v1/proyecciones/gestiones')->assertOk()->assertExactJson(['data' => [2027, 2026]]);
});

it('el buscador de personas encuentra por nombre o CI y solo lo usa quien tiene el permiso', function () {
    Passport::actingAs($this->jefe);

    $this->getJson('/api-v1/personas-ascenso?q=quispe')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.persona_id', 100)->assertJsonPath('meta.total', 1);
    $this->getJson('/api-v1/personas-ascenso?q=222')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nombre_completo', 'ROJAS ANA');
    $this->getJson('/api-v1/personas-ascenso')->assertOk()->assertJsonCount(3, 'data');

    Passport::actingAs(usuarioConRol('militar'));
    $this->getJson('/api-v1/personas-ascenso')->assertForbidden();
});

it('quien no tiene el permiso no accede a la proyección', function () {
    Passport::actingAs(usuarioConRol('militar'));

    $this->getJson('/api-v1/proyecciones')->assertForbidden();
    $this->postJson('/api-v1/proyecciones', ['persona_id' => 100, 'gestion' => 2027])->assertForbidden();
    $this->getJson('/api-v1/convocatoria')->assertForbidden();
    $this->postJson('/api-v1/convocatoria/procesar', ['gestion' => 2027])->assertForbidden();
});

it('quien no puede eliminar no ve las proyecciones eliminadas', function () {
    $lector = usuarioConRol('admin_institucion');
    $lector->givePermissionTo(Permission::findByName('proyecciones.index', 'api'));
    Passport::actingAs($lector);

    $this->getJson('/api-v1/proyecciones')->assertOk();
    $this->getJson('/api-v1/proyecciones?trashed=with')->assertForbidden();
});

// ---------------------------------------------------------------------------------------------------------------------
// Convocatoria
// ---------------------------------------------------------------------------------------------------------------------

it('procesar pasa la proyección de la gestión a resultados sin duplicar', function () {
    ProyeccionAscenso::create(['persona_id' => 100, 'gestion' => 2027, 'estado' => 'postulante']);
    ProyeccionAscenso::create(['persona_id' => 101, 'gestion' => 2027, 'estado' => 'convocado']);
    ProyeccionAscenso::create(['persona_id' => 101, 'gestion' => 2028, 'estado' => 'postulante']);
    AscensoResultado::create(['persona_id' => 100, 'gestion' => 2027, 'estado_ascenso' => 'postulante', 'estado_proceso' => 'proceso']);
    Passport::actingAs($this->jefe);

    $this->postJson('/api-v1/convocatoria/procesar', ['gestion' => 2027])->assertOk()->assertJsonPath('nuevos', 1);
    $this->postJson('/api-v1/convocatoria/procesar', ['gestion' => 2027])->assertOk()->assertJsonPath('nuevos', 0);

    expect(AscensoResultado::where('gestion', 2027)->count())->toBe(2);
    expect(AscensoResultado::where('persona_id', 101)->value('estado_ascenso'))->toBe('convocado');
    expect(AscensoResultado::where('gestion', 2028)->count())->toBe(0);
});

it('procesar exige una gestión con proyecciones', function () {
    Passport::actingAs($this->jefe);

    $this->postJson('/api-v1/convocatoria/procesar', [])->assertUnprocessable()->assertJsonValidationErrors('gestion');
    $this->postJson('/api-v1/convocatoria/procesar', ['gestion' => 2030])->assertNotFound();
});

it('la convocatoria lista los resultados con filtros', function () {
    AscensoResultado::create(['persona_id' => 100, 'gestion' => 2027, 'estado_ascenso' => 'convocado', 'estado_proceso' => 'proceso']);
    AscensoResultado::create(['persona_id' => 101, 'gestion' => 2027, 'estado_ascenso' => 'proceso', 'estado_proceso' => 'proceso']);
    AscensoResultado::create(['persona_id' => 101, 'gestion' => 2026, 'estado_ascenso' => 'proceso', 'estado_proceso' => 'proceso']);
    Passport::actingAs($this->jefe);

    $this->getJson('/api-v1/convocatoria?gestion=2027')->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api-v1/convocatoria?gestion=2027&estado_ascenso=convocado')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.persona.nombre_completo', 'QUISPE MAMANI JUAN');
    $this->getJson('/api-v1/convocatoria?q=rojas&perPage=5')->assertOk()->assertJsonPath('meta.total', 2);
    $this->getJson('/api-v1/convocatoria?gestion=2027&estado_proceso=ascendido')->assertOk()->assertJsonCount(0, 'data');
});

// ---------------------------------------------------------------------------------------------------------------------
// Resultado final
// ---------------------------------------------------------------------------------------------------------------------

function resultadoPendiente(int $personaId = 100): AscensoResultado
{
    return AscensoResultado::create(['persona_id' => $personaId, 'gestion' => 2027, 'estado_ascenso' => 'convocado', 'estado_proceso' => 'proceso']);
}

it('lista los grados que existen en el personal', function () {
    Passport::actingAs($this->jefe);

    $this->getJson('/api-v1/convocatoria/grados')->assertOk()->assertExactJson(['data' => [
        ['id' => 3, 'descripcion' => 'TCNL'], ['id' => 4, 'descripcion' => 'MAY'], ['id' => 5, 'descripcion' => 'CAP'],
    ]]);
});

it('registra a una persona como ascendida con su grado nuevo y su fecha', function () {
    $resultado = resultadoPendiente();
    Passport::actingAs($this->jefe);

    $this->putJson("/api-v1/convocatoria/{$resultado->id}", ['estado_proceso' => 'ascendido', 'grado_nuevo_id' => 4, 'fecha_ascenso' => '2027-08-07', 'observacion' => 'Con felicitación'])
        ->assertOk()
        ->assertJsonPath('data.estado_proceso', 'ascendido')
        ->assertJsonPath('data.grado_anterior_id', 5)
        ->assertJsonPath('data.grado_anterior_descripcion', 'CAP')
        ->assertJsonPath('data.grado_nuevo_descripcion', 'MAY')
        ->assertJsonPath('data.fecha_ascenso', '2027-08-07')
        ->assertJsonPath('data.motivo', null);
});

it('registra a una persona como resagada con su motivo', function () {
    $resultado = resultadoPendiente();
    Passport::actingAs($this->jefe);

    $this->putJson("/api-v1/convocatoria/{$resultado->id}", ['estado_proceso' => 'resagado', 'motivo' => 'deudas', 'observacion' => 'Observada por el ministerio'])
        ->assertOk()
        ->assertJsonPath('data.estado_proceso', 'resagado')
        ->assertJsonPath('data.motivo', 'deudas')
        ->assertJsonPath('data.grado_nuevo_id', null)
        ->assertJsonPath('data.fecha_ascenso', null);
});

it('al volver a «proceso» se borra el resultado anterior', function () {
    $resultado = resultadoPendiente();
    Passport::actingAs($this->jefe);
    $this->putJson("/api-v1/convocatoria/{$resultado->id}", ['estado_proceso' => 'ascendido', 'grado_nuevo_id' => 4, 'fecha_ascenso' => '2027-08-07'])->assertOk();

    $this->putJson("/api-v1/convocatoria/{$resultado->id}", ['estado_proceso' => 'proceso', 'observacion' => 'x'])
        ->assertOk()
        ->assertJsonPath('data.estado_proceso', 'proceso')
        ->assertJsonPath('data.grado_anterior_id', null)
        ->assertJsonPath('data.grado_nuevo_id', null)
        ->assertJsonPath('data.fecha_ascenso', null)
        ->assertJsonPath('data.observacion', null);
});

it('valida lo que pide cada resultado', function () {
    $resultado = resultadoPendiente();
    Passport::actingAs($this->jefe);
    $url = "/api-v1/convocatoria/{$resultado->id}";

    $this->putJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('estado_proceso');
    $this->putJson($url, ['estado_proceso' => 'ganador'])->assertUnprocessable()->assertJsonValidationErrors('estado_proceso');
    $this->putJson($url, ['estado_proceso' => 'ascendido'])->assertUnprocessable()->assertJsonValidationErrors(['grado_nuevo_id', 'fecha_ascenso']);
    $this->putJson($url, ['estado_proceso' => 'ascendido', 'grado_nuevo_id' => 99, 'fecha_ascenso' => '2027-08-07'])->assertUnprocessable()->assertJsonValidationErrors('grado_nuevo_id');
    $this->putJson($url, ['estado_proceso' => 'ascendido', 'grado_nuevo_id' => 5, 'fecha_ascenso' => '2027-08-07'])->assertUnprocessable()->assertJsonValidationErrors('grado_nuevo_id');
    $this->putJson($url, ['estado_proceso' => 'resagado'])->assertUnprocessable()->assertJsonValidationErrors('motivo');
    $this->putJson($url, ['estado_proceso' => 'resagado', 'motivo' => 'capricho'])->assertUnprocessable()->assertJsonValidationErrors('motivo');
    $this->putJson($url, ['estado_proceso' => 'resagado', 'motivo' => 'salud', 'grado_nuevo_id' => 4])->assertUnprocessable()->assertJsonValidationErrors('grado_nuevo_id');
});

it('solo quien tiene el permiso registra resultados', function () {
    $resultado = resultadoPendiente();
    $lector = usuarioConRol('admin_institucion');
    $lector->givePermissionTo(Permission::findByName('convocatoria.index', 'api'));
    Passport::actingAs($lector);

    $this->getJson('/api-v1/convocatoria')->assertOk();
    $this->putJson("/api-v1/convocatoria/{$resultado->id}", ['estado_proceso' => 'resagado', 'motivo' => 'salud'])->assertForbidden();
    expect($resultado->fresh()->estado_proceso)->toBe('proceso');
});
