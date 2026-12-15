<?php

use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
});

function tema(array $extra = []): array
{
    return ['tema' => $extra + [
        'modo' => 'dark',
        'skin' => 'bordered',
        'navegacion_semioscura' => true,
        'ancho_contenido' => 'fluid',
        'menu_colapsado' => true,
        'disposicion' => 'vertical',
        'color_primario' => [
            'claro' => ['principal' => '#0D9394', 'oscuro' => '#0C8485'],
            'oscuro' => null,
        ],
    ]];
}

it('un usuario sin preferencias recibe un objeto vacío', function () {
    Passport::actingAs(usuarioConRol('operador'));

    $respuesta = $this->getJson('/api-v1/auth/me')->assertOk();

    expect($respuesta->json('data.preferencias'))->toBe([]);
});

it('guarda las preferencias del usuario y las entrega al iniciar sesión', function () {
    $usuario = usuarioConRol('operador');
    Passport::actingAs($usuario);

    $this->putJson('/api-v1/auth/preferencias', tema())->assertOk()
        ->assertJsonPath('data.preferencias.tema.modo', 'dark')
        ->assertJsonPath('data.preferencias.tema.color_primario.claro.principal', '#0D9394');

    $this->getJson('/api-v1/auth/me')->assertOk()
        ->assertJsonPath('data.preferencias.tema.skin', 'bordered')
        ->assertJsonPath('data.preferencias.tema.menu_colapsado', true);

    expect($usuario->fresh()->preferencias['tema']['ancho_contenido'])->toBe('fluid');
});

it('reemplaza la sección enviada y conserva las otras', function () {
    $usuario = usuarioConRol('operador');
    $usuario->forceFill(['preferencias' => ['otra_seccion' => ['a' => 1], 'tema' => ['modo' => 'light']]])->save();
    Passport::actingAs($usuario);

    $this->putJson('/api-v1/auth/preferencias', ['tema' => ['modo' => 'dark']])->assertOk();

    // jsonb no conserva el orden de las claves: se compara el contenido.
    expect($usuario->fresh()->preferencias)->toEqual(['otra_seccion' => ['a' => 1], 'tema' => ['modo' => 'dark']]);
});

it('cada usuario guarda las suyas sin afectar a los demás', function () {
    $otro = usuarioConRol('operador');
    Passport::actingAs(usuarioConRol('administrador'));

    $this->putJson('/api-v1/auth/preferencias', tema())->assertOk();

    expect($otro->fresh()->preferencias)->toBeNull();
});

it('no entrega las preferencias en los listados de usuarios', function () {
    $admin = usuarioConRol('administrador');
    $admin->forceFill(['preferencias' => tema()])->save();
    Passport::actingAs($admin);

    $this->getJson('/api-v1/users')->assertOk()->assertJsonMissingPath('data.0.preferencias');
});

it('rechaza valores desconocidos y claves ajenas', function (array $entrada, string $campo) {
    Passport::actingAs(usuarioConRol('operador'));

    $this->putJson('/api-v1/auth/preferencias', $entrada)->assertUnprocessable()->assertJsonValidationErrors($campo);
})->with([
    'modo inválido' => [['tema' => ['modo' => 'rosado']], 'tema.modo'],
    'ancho inválido' => [['tema' => ['ancho_contenido' => 'enorme']], 'tema.ancho_contenido'],
    'booleano inválido' => [['tema' => ['menu_colapsado' => 'quizas']], 'tema.menu_colapsado'],
    'color que no es hexadecimal' => [['tema' => ['color_primario' => ['claro' => ['principal' => 'rojo', 'oscuro' => '#000000']]]], 'tema.color_primario.claro.principal'],
    'clave que no existe' => [['tema' => ['<script>' => 'x']], 'tema'],
    'sin la sección tema' => [[], 'tema'],
]);

it('exige iniciar sesión', function () {
    $this->putJson('/api-v1/auth/preferencias', tema())->assertUnauthorized();
});

it('permite volver al color por defecto con null', function () {
    $usuario = usuarioConRol('operador');
    Passport::actingAs($usuario);

    $this->putJson('/api-v1/auth/preferencias', tema())->assertOk();
    $this->putJson('/api-v1/auth/preferencias', ['tema' => ['modo' => 'system', 'color_primario' => ['claro' => null, 'oscuro' => null]]])->assertOk();

    expect($usuario->fresh()->preferencias['tema'])->toBe(['modo' => 'system', 'color_primario' => ['claro' => null, 'oscuro' => null]]);
});
