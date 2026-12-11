<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
});

/** Una sesión abierta del usuario en otro equipo (un access token real, para comprobar que se cierra). */
function sesionAbierta(User $usuario)
{
    app(ClientRepository::class)->createPersonalAccessGrantClient('Pruebas');

    return $usuario->createToken('otro equipo')->token;
}

// 👉 Mi perfil

it('permite a cualquier usuario cambiar su propio nombre, sin pedir permisos', function () {
    $usuario = usuarioConRol('operador');
    Passport::actingAs($usuario);

    $this->putJson('/api-v1/auth/perfil', ['name' => '  Ana   María  Pérez '])->assertOk()
        ->assertJsonPath('data.name', 'Ana María Pérez');

    expect($usuario->fresh()->name)->toBe('Ana María Pérez');
});

it('no deja cambiar el correo desde el perfil', function () {
    $usuario = usuarioConRol('operador');
    $correo = $usuario->email;
    Passport::actingAs($usuario);

    $this->putJson('/api-v1/auth/perfil', ['name' => 'Ana Pérez', 'email' => 'otro@correo.com'])->assertOk();

    expect($usuario->fresh()->email)->toBe($correo);
});

it('valida el nombre y exige iniciar sesión', function () {
    $this->putJson('/api-v1/auth/perfil', ['name' => 'Ana'])->assertUnauthorized();

    Passport::actingAs(usuarioConRol('operador'));
    $this->putJson('/api-v1/auth/perfil', ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
});

// 👉 Cambiar mi contraseña

it('cambia la contraseña con la actual y cierra las otras sesiones', function () {
    $usuario = usuarioConRol('operador');
    $usuario->forceFill(['password' => 'ClaveVieja#2026'])->save();
    $otraSesion = sesionAbierta($usuario);
    Passport::actingAs($usuario);

    $this->putJson('/api-v1/auth/contrasena', [
        'current_password' => 'ClaveVieja#2026',
        'password' => 'ClaveNueva#2027',
        'password_confirmation' => 'ClaveNueva#2027',
    ])->assertOk()->assertJsonPath('message', fn (string $m) => str_contains($m, 'actualizada'));

    expect(Hash::check('ClaveNueva#2027', $usuario->fresh()->password))->toBeTrue()
        ->and($otraSesion->fresh()->revoked)->toBeTrue();
});

it('rechaza una contraseña actual incorrecta, una nueva débil o igual, y una confirmación distinta', function (array $cambios, string $campo) {
    $usuario = usuarioConRol('operador');
    $usuario->forceFill(['password' => 'ClaveVieja#2026'])->save();
    Passport::actingAs($usuario);

    $datos = $cambios + ['current_password' => 'ClaveVieja#2026', 'password' => 'ClaveNueva#2027', 'password_confirmation' => 'ClaveNueva#2027'];

    $this->putJson('/api-v1/auth/contrasena', $datos)->assertUnprocessable()->assertJsonValidationErrors($campo);
    expect(Hash::check('ClaveVieja#2026', $usuario->fresh()->password))->toBeTrue();
})->with([
    'actual incorrecta' => [['current_password' => 'no-es-esa'], 'current_password'],
    'nueva débil' => [['password' => 'abc', 'password_confirmation' => 'abc'], 'password'],
    'nueva igual a la actual' => [['password' => 'ClaveVieja#2026', 'password_confirmation' => 'ClaveVieja#2026'], 'password'],
    'confirmación distinta' => [['password_confirmation' => 'Otra#2027xx'], 'password'],
]);

it('exige iniciar sesión para cambiar la contraseña', function () {
    $this->putJson('/api-v1/auth/contrasena', ['current_password' => 'x', 'password' => 'y'])->assertUnauthorized();
});

// 👉 Olvidé mi contraseña

it('envía el enlace de recuperación al frontend, sin iniciar sesión', function () {
    Notification::fake();
    config(['app.frontend_url' => 'https://certificaciones.emi.edu.bo']);
    $usuario = usuarioConRol('operador');

    $this->postJson('/api-v1/auth/olvide-contrasena', ['email' => strtoupper($usuario->email)])->assertOk();

    Notification::assertSentTo($usuario, ResetPassword::class, function (ResetPassword $notificacion) use ($usuario) {
        $url = (new ReflectionClass($notificacion))->hasProperty('token') ? ResetPassword::$createUrlCallback : null;
        $enlace = call_user_func($url, $usuario, $notificacion->token);

        return str_starts_with($enlace, 'https://certificaciones.emi.edu.bo/restablecer-contrasena?token=')
            && str_contains($enlace, 'email='.urlencode($usuario->email));
    });
});

it('responde igual aunque el correo no exista, para no revelar quién tiene cuenta', function () {
    Notification::fake();
    $usuario = usuarioConRol('operador');

    $existente = $this->postJson('/api-v1/auth/olvide-contrasena', ['email' => $usuario->email])->assertOk()->json('message');
    $inexistente = $this->postJson('/api-v1/auth/olvide-contrasena', ['email' => 'nadie@correo.com'])->assertOk()->json('message');

    expect($inexistente)->toBe($existente);
    Notification::assertSentToTimes($usuario, ResetPassword::class, 1);
    Notification::assertCount(1);
});

it('no envía el enlace a un usuario desactivado', function () {
    Notification::fake();
    $usuario = usuarioConRol('operador');
    $usuario->delete();

    $this->postJson('/api-v1/auth/olvide-contrasena', ['email' => $usuario->email])->assertOk();

    Notification::assertNothingSent();
});

it('valida el correo al pedir el enlace', function () {
    $this->postJson('/api-v1/auth/olvide-contrasena', ['email' => 'no-es-correo'])->assertUnprocessable()->assertJsonValidationErrors('email');
});

// 👉 Restablecer con el enlace

it('restablece la contraseña con el enlace y cierra todas las sesiones', function () {
    $usuario = usuarioConRol('operador');
    $sesion = sesionAbierta($usuario);
    $token = Password::createToken($usuario);

    $this->postJson('/api-v1/auth/restablecer-contrasena', [
        'token' => $token,
        'email' => $usuario->email,
        'password' => 'ClaveNueva#2027',
        'password_confirmation' => 'ClaveNueva#2027',
    ])->assertOk();

    expect(Hash::check('ClaveNueva#2027', $usuario->fresh()->password))->toBeTrue()
        ->and($sesion->fresh()->revoked)->toBeTrue();
});

it('el enlace sirve una sola vez', function () {
    $usuario = usuarioConRol('operador');
    $token = Password::createToken($usuario);
    $datos = ['token' => $token, 'email' => $usuario->email, 'password' => 'ClaveNueva#2027', 'password_confirmation' => 'ClaveNueva#2027'];

    $this->postJson('/api-v1/auth/restablecer-contrasena', $datos)->assertOk();
    $this->postJson('/api-v1/auth/restablecer-contrasena', $datos)->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('rechaza un enlace inventado o de otro correo, y una contraseña débil', function () {
    $usuario = usuarioConRol('operador');
    $otro = User::factory()->create();
    $token = Password::createToken($usuario);

    $this->postJson('/api-v1/auth/restablecer-contrasena', ['token' => 'inventado', 'email' => $usuario->email, 'password' => 'ClaveNueva#2027', 'password_confirmation' => 'ClaveNueva#2027'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
    $this->postJson('/api-v1/auth/restablecer-contrasena', ['token' => $token, 'email' => $otro->email, 'password' => 'ClaveNueva#2027', 'password_confirmation' => 'ClaveNueva#2027'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
    $this->postJson('/api-v1/auth/restablecer-contrasena', ['token' => $token, 'email' => $usuario->email, 'password' => 'abc', 'password_confirmation' => 'abc'])
        ->assertUnprocessable()->assertJsonValidationErrors('password');
});
