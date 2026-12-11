<?php

use App\Mail\CodigoActivacionMilitar;
use App\Models\CuentaMilitar;
use App\Models\PersonaAscenso;
use App\Models\User;
use App\Models\VerificacionCuentaMilitar;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    (new RoleSeeder)->run();
    Mail::fake();
    Cache::flush(); // el límite de solicitudes por minuto se cuenta entre pruebas

    $this->persona = PersonaAscenso::create([
        'persona_id' => 1081, 'apellido_paterno' => 'Quispe', 'apellido_materno' => 'Mamani', 'nombres' => 'Juan',
        'nombre_completo' => 'QUISPE MAMANI JUAN', 'ci' => '1234567', 'estado' => 'Activo',
    ]);
    $this->datos = ['apellido_paterno' => ' quispe ', 'ci' => '1234567', 'email' => ' Juan@Gmail.com '];
});

function codigoEnviado(): string
{
    $codigo = null;
    Mail::assertSent(CodigoActivacionMilitar::class, function (CodigoActivacionMilitar $correo) use (&$codigo) {
        $codigo = $correo->codigo;

        return $correo->hasTo('juan@gmail.com');
    });

    return $codigo;
}

it('envía un código de 6 dígitos al correo indicado', function () {
    $this->postJson('/api-v1/auth/militar/codigo', $this->datos)->assertOk();

    expect(codigoEnviado())->toMatch('/^\d{6}$/')
        ->and(VerificacionCuentaMilitar::where('persona_id', 1081)->value('email'))->toBe('juan@gmail.com');
});

it('responde el mismo error genérico si los datos no corresponden a una persona activa', function () {
    $this->persona->update(['estado' => 'Baja']);

    $this->postJson('/api-v1/auth/militar/codigo', $this->datos)
        ->assertUnprocessable()->assertJsonValidationErrors('email');
    $this->postJson('/api-v1/auth/militar/codigo', ['ci' => '999'] + $this->datos)
        ->assertUnprocessable()->assertJsonValidationErrors('email');

    Mail::assertNothingSent();
});

it('no entrega un código si el correo ya lo usa otro usuario', function () {
    User::factory()->create(['email' => 'juan@gmail.com']);

    $this->postJson('/api-v1/auth/militar/codigo', $this->datos)
        ->assertUnprocessable()->assertJsonValidationErrors('email');

    Mail::assertNothingSent();
});

it('crea la cuenta con rol militar al confirmar el código y ya puede ingresar', function () {
    $this->postJson('/api-v1/auth/militar/codigo', $this->datos)->assertOk();
    $codigo = codigoEnviado();

    $this->postJson('/api-v1/auth/militar/activar', $this->datos + ['code' => $codigo, 'password' => 'Clave-segura-2026', 'password_confirmation' => 'Clave-segura-2026'])
        ->assertCreated();

    $usuario = User::where('email', 'juan@gmail.com')->firstOrFail();

    expect($usuario->hasRole('militar'))->toBeTrue()
        ->and($usuario->name)->toBe('QUISPE MAMANI JUAN')
        ->and(Hash::check('Clave-segura-2026', $usuario->password))->toBeTrue()
        ->and(CuentaMilitar::where('user_id', $usuario->id)->value('persona_id'))->toBe(1081)
        ->and(VerificacionCuentaMilitar::count())->toBe(0)
        ->and(DB::table('user_audit_logs')->where('event', 'created')->where('target_user_id', $usuario->id)->exists())->toBeTrue();
});

it('rechaza un código incorrecto y bloquea después de 5 intentos', function () {
    $this->postJson('/api-v1/auth/militar/codigo', $this->datos)->assertOk();
    $codigo = codigoEnviado();
    $contrasena = ['password' => 'Clave-segura-2026', 'password_confirmation' => 'Clave-segura-2026'];

    $this->postJson('/api-v1/auth/militar/activar', $this->datos + ['code' => '000000'] + $contrasena)
        ->assertUnprocessable()->assertJsonValidationErrors('code');
    expect(VerificacionCuentaMilitar::value('attempts'))->toBe(1);

    // Con 5 intentos gastados, ni el código correcto sirve (el límite de solicitudes por minuto impide probarlo con 5 llamadas seguidas).
    VerificacionCuentaMilitar::query()->update(['attempts' => 5]);
    $this->postJson('/api-v1/auth/militar/activar', $this->datos + ['code' => $codigo] + $contrasena)
        ->assertUnprocessable()->assertJsonValidationErrors('code');

    expect(User::where('email', 'juan@gmail.com')->exists())->toBeFalse();
});

it('rechaza un código vencido', function () {
    $this->postJson('/api-v1/auth/militar/codigo', $this->datos)->assertOk();
    $codigo = codigoEnviado();
    VerificacionCuentaMilitar::query()->update(['expires_at' => now()->subMinute()]);

    $this->postJson('/api-v1/auth/militar/activar', $this->datos + ['code' => $codigo, 'password' => 'Clave-segura-2026', 'password_confirmation' => 'Clave-segura-2026'])
        ->assertUnprocessable()->assertJsonValidationErrors('code');

    expect(User::where('email', 'juan@gmail.com')->exists())->toBeFalse();
});

it('no permite activar dos veces la misma persona', function () {
    $this->postJson('/api-v1/auth/militar/codigo', $this->datos)->assertOk();
    $codigo = codigoEnviado();
    $this->postJson('/api-v1/auth/militar/activar', $this->datos + ['code' => $codigo, 'password' => 'Clave-segura-2026', 'password_confirmation' => 'Clave-segura-2026'])->assertCreated();

    $this->postJson('/api-v1/auth/militar/codigo', ['email' => 'otro@gmail.com'] + $this->datos)
        ->assertUnprocessable()->assertJsonValidationErrors('email');
});
