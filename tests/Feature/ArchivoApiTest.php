<?php

use App\Models\Archivo;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
    Storage::fake(Archivo::DISCO);
});

it('sube un PDF al disco privado con nombre aleatorio y lo descarga con su nombre original', function () {
    Passport::actingAs(usuarioConRol('administrador'));

    $respuesta = $this->post('/api-v1/archivos', ['archivo' => UploadedFile::fake()->create('voucher de pago.pdf', 200, 'application/pdf')], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.nombre_original', 'voucher de pago.pdf')
        ->assertJsonPath('data.mime', 'application/pdf');

    $archivo = Archivo::findOrFail($respuesta->json('data.id'));
    expect($archivo->ruta)->toMatch('#^archivos/\d{4}/\d{2}/[0-9a-f-]{36}\.pdf$#')
        ->and($archivo->created_by)->not->toBeNull();
    Storage::disk(Archivo::DISCO)->assertExists($archivo->ruta);

    $this->get($respuesta->json('data.url'))->assertOk()->assertDownload('voucher de pago.pdf');
});

it('rechaza ejecutables y archivos que no son pdf, jpg ni png, aunque cambien la extensión', function () {
    Passport::actingAs(usuarioConRol('administrador'));

    $this->post('/api-v1/archivos', ['archivo' => UploadedFile::fake()->create('programa.exe', 10, 'application/x-msdownload')], ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonValidationErrors('archivo');
    // Archivo real (no fake): su tipo se detecta por el contenido, no por el nombre.
    $ruta = tempnam(sys_get_temp_dir(), 'php');
    file_put_contents($ruta, "<?php echo 'hola';");
    $this->post('/api-v1/archivos', ['archivo' => new UploadedFile($ruta, 'falso.pdf', null, null, true)], ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonValidationErrors('archivo');
    $this->post('/api-v1/archivos', ['archivo' => UploadedFile::fake()->create('grande.pdf', Archivo::MAXIMO_KB + 1, 'application/pdf')], ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonValidationErrors('archivo');
});

it('exige autenticación y el permiso correspondiente', function () {
    $archivo = Archivo::guardar(UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'));

    $this->post('/api-v1/archivos', [], ['Accept' => 'application/json'])->assertUnauthorized();
    $this->getJson("/api-v1/archivos/{$archivo->id}")->assertUnauthorized();

    Passport::actingAs(usuarioConRol('operador'));
    $this->post('/api-v1/archivos', ['archivo' => UploadedFile::fake()->create('b.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])->assertForbidden();
    $this->getJson("/api-v1/archivos/{$archivo->id}")->assertForbidden();
});

it('devuelve 404 si el registro existe pero el archivo ya no está en el disco', function () {
    Passport::actingAs(usuarioConRol('administrador'));
    $archivo = Archivo::factory()->create();

    $this->getJson("/api-v1/archivos/{$archivo->id}")->assertNotFound();
});

it('registra quién creó el archivo y respeta lo asignado sin sesión', function () {
    $sinSesion = Archivo::factory()->create();
    expect($sinSesion->created_by)->toBeNull();

    $ana = usuarioConRol('administrador');
    Passport::actingAs($ana);
    $conSesion = Archivo::factory()->create();
    $conSesion->update(['nombre_original' => 'nuevo.pdf']);

    expect($conSesion->fresh())->created_by->toBe($ana->id)->updated_by->toBe($ana->id)
        ->and($conSesion->creador->is($ana))->toBeTrue();
});
