<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Client;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

// `administrador` administra usuarios (PermissionSeeder) pero no es SuperAdmin; `operador` no tiene `users.*`.
beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
});

function rolId(string $rol): int
{
    return Role::findByName($rol, 'api')->id;
}

it('lista usuarios con sus roles, filtra, ordena y pagina', function () {
    Passport::actingAs(tap(usuarioConRol('administrador'))->update(['name' => 'Aarón Admin']));
    User::factory()->create(['name' => 'Ana Rojas', 'email' => 'ana@emi.edu.bo'])->assignRole('responsable');
    User::factory()->create(['name' => 'Bruno Paz']);

    $this->getJson('/api-v1/users?filter[name]=rojas&included=roles')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.email', 'ana@emi.edu.bo')
        ->assertJsonPath('data.0.roles.0.name', 'responsable');

    $this->getJson('/api-v1/users?role_id='.rolId('responsable'))->assertOk()->assertJsonCount(1, 'data');

    $this->getJson('/api-v1/users?sort=-name&perPage=2')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('data.0.name', 'Bruno Paz');
});

it('crea un usuario con roles, guarda el correo en minúsculas y la contraseña cifrada', function () {
    Passport::actingAs(usuarioConRol('administrador'));

    $this->postJson('/api-v1/users', [
        'name' => 'Carla Vargas',
        'email' => 'Carla.Vargas@EMI.edu.bo',
        'password' => 'Clave-Segura-2026',
        'password_confirmation' => 'Clave-Segura-2026',
        'roles' => [rolId('responsable'), rolId('operador')],
    ])->assertCreated()
        ->assertJsonPath('data.email', 'carla.vargas@emi.edu.bo')
        ->assertJsonCount(2, 'data.roles')
        ->assertJsonMissingPath('data.password');

    $user = User::where('email', 'carla.vargas@emi.edu.bo')->sole();
    expect(Hash::check('Clave-Segura-2026', $user->password))->toBeTrue()
        ->and($user->hasAllRoles(['responsable', 'operador']))->toBeTrue();
});

it('valida los datos del usuario', function () {
    Passport::actingAs(usuarioConRol('administrador'));
    $existente = User::factory()->create(['email' => 'repetido@emi.edu.bo']);
    $existente->delete();

    $this->postJson('/api-v1/users', [
        'email' => 'REPETIDO@emi.edu.bo',
        'password' => 'corta',
        'password_confirmation' => 'otra',
        'roles' => [999],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'password', 'roles.0']);
});

it('edita un usuario sin exigir la contraseña y cambia sus roles', function () {
    Passport::actingAs(usuarioConRol('administrador'));
    $user = usuarioConRol('operador');

    $this->patchJson("/api-v1/users/{$user->id}", ['name' => 'Nombre Nuevo', 'roles' => [rolId('responsable')]])
        ->assertOk()
        ->assertJsonPath('data.name', 'Nombre Nuevo')
        ->assertJsonCount(1, 'data.roles')
        ->assertJsonPath('data.roles.0.name', 'responsable');
});

it('al cambiar la contraseña revoca los tokens del usuario', function () {
    Passport::actingAs(usuarioConRol('administrador'));
    $user = usuarioConRol('operador');
    $token = $user->tokens()->forceCreate([
        'id' => 'token-de-prueba', 'client_id' => Client::factory()->asPasswordClient()->create()->id, 'revoked' => false,
    ]);
    Passport::refreshToken()->newQuery()->forceCreate([
        'id' => 'refresh-de-prueba', 'access_token_id' => $token->id, 'revoked' => false,
    ]);

    $this->patchJson("/api-v1/users/{$user->id}", ['password' => 'Otra-Clave-2026', 'password_confirmation' => 'Otra-Clave-2026'])
        ->assertOk();

    expect($token->fresh()->revoked)->toBeTrue()
        ->and(Passport::refreshToken()->newQuery()->find('refresh-de-prueba')->revoked)->toBeTrue();
});

it('desactiva, lista desactivados y reactiva un usuario', function () {
    Passport::actingAs(usuarioConRol('administrador'));
    $user = usuarioConRol('operador');

    $this->deleteJson("/api-v1/users/{$user->id}")->assertNoContent();
    $this->assertSoftDeleted($user);

    $this->getJson('/api-v1/users?trashed=only')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $user->id);
    $this->getJson("/api-v1/users/{$user->id}")->assertOk()->assertJsonPath('data.id', $user->id);

    $this->patchJson("/api-v1/users/{$user->id}/restore")->assertOk()->assertJsonPath('data.deleted_at', null);
    $this->assertNotSoftDeleted($user);
});

it('nadie se desactiva a sí mismo ni cambia sus propios roles', function () {
    $admin = usuarioConRol('administrador');
    Passport::actingAs($admin);

    $this->deleteJson("/api-v1/users/{$admin->id}")->assertForbidden();
    $this->patchJson("/api-v1/users/{$admin->id}", ['roles' => [rolId('administrador'), rolId('responsable')]])
        ->assertUnprocessable()->assertJsonValidationErrors('roles');
    $this->patchJson("/api-v1/users/{$admin->id}", ['name' => 'Mi nombre'])->assertOk();
});

it('solo un SuperAdmin asigna el rol SuperAdmin o modifica a un SuperAdmin', function () {
    $superAdmin = usuarioConRol('SuperAdmin');
    $user = usuarioConRol('operador');

    Passport::actingAs(usuarioConRol('administrador'));
    $this->patchJson("/api-v1/users/{$user->id}", ['roles' => [rolId('SuperAdmin')]])
        ->assertUnprocessable()->assertJsonValidationErrors('roles');
    $this->patchJson("/api-v1/users/{$superAdmin->id}", ['name' => 'Otro'])->assertForbidden();
    $this->deleteJson("/api-v1/users/{$superAdmin->id}")->assertForbidden();

    Passport::actingAs($superAdmin);
    $this->patchJson("/api-v1/users/{$user->id}", ['roles' => [rolId('SuperAdmin')]])->assertOk();
});

it('exige el permiso correspondiente y autenticación', function () {
    $user = usuarioConRol('responsable');

    $this->getJson('/api-v1/users')->assertUnauthorized();

    Passport::actingAs(usuarioConRol('operador'));
    $this->getJson('/api-v1/users')->assertForbidden();
    $this->postJson('/api-v1/users', [])->assertForbidden();
    $this->patchJson("/api-v1/users/{$user->id}", ['name' => 'X'])->assertForbidden();
    $this->deleteJson("/api-v1/users/{$user->id}")->assertForbidden();
});

it('busca usuarios por nombre o por correo con el parámetro q', function () {
    Passport::actingAs(tap(usuarioConRol('administrador'))->update(['name' => 'Aarón Admin', 'email' => 'admin@emi.edu.bo']));
    User::factory()->create(['name' => 'Ana Rojas', 'email' => 'ana@emi.edu.bo']);
    User::factory()->create(['name' => 'Bruno Paz', 'email' => 'rojas.bruno@emi.edu.bo']);
    User::factory()->create(['name' => 'Carla Soto', 'email' => 'carla@emi.edu.bo']);

    $this->getJson('/api-v1/users?q=ROJAS&sort=name')->assertOk()->assertJsonPath('data.*.name', ['Ana Rojas', 'Bruno Paz']);
    $this->getJson('/api-v1/users?q=carla@')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api-v1/users?q=')->assertOk()->assertJsonCount(4, 'data');
});

it('el listado de roles informa cuántos usuarios activos tiene cada uno', function () {
    Passport::actingAs(usuarioConRol('administrador'));
    User::factory()->count(2)->create()->each->assignRole('operador');
    User::factory()->create()->assignRole('operador')->delete();

    $roles = collect($this->getJson('/api-v1/roles')->assertOk()->json('data'))->pluck('users_count', 'name');

    expect($roles['operador'])->toBe(2)
        ->and($roles['administrador'])->toBe(1)
        ->and($roles['responsable'])->toBe(0);
});

it('devuelve los errores de validación en español', function () {
    Passport::actingAs(usuarioConRol('administrador'));
    User::factory()->create(['email' => 'ana@emi.edu.bo']);

    $this->postJson('/api-v1/users', ['name' => '', 'email' => 'ana@emi.edu.bo', 'password' => 'Clave2026*x', 'password_confirmation' => 'otra'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.name.0', 'El campo nombre es obligatorio.')
        ->assertJsonPath('errors.email.0', 'El valor del campo correo ya está en uso.')
        ->assertJsonPath('errors.password.0', 'La confirmación de contraseña no coincide.');
});

it('el administrador puede leer los permisos pero no modificarlos', function () {
    Passport::actingAs(usuarioConRol('administrador'));

    $this->getJson('/api-v1/permissions')->assertOk();
    $this->postJson('/api-v1/permissions', ['name' => 'x.y', 'guard_name' => 'api'])->assertForbidden();
    $this->getJson('/api-v1/menu-items')->assertForbidden();
});

it('el administrador consulta los roles pero solo el SuperAdmin los modifica', function () {
    $rol = Role::findByName('operador', 'api');

    Passport::actingAs(usuarioConRol('administrador'));
    $this->getJson('/api-v1/roles')->assertOk();
    $this->putJson("/api-v1/roles/{$rol->id}", ['name' => 'operador', 'permissions' => [Permission::findByName('users.index', 'api')->id]])->assertForbidden();
    $this->deleteJson("/api-v1/roles/{$rol->id}")->assertForbidden();

    Passport::actingAs(usuarioConRol('SuperAdmin'));
    $this->putJson("/api-v1/roles/{$rol->id}", ['name' => 'operador', 'permissions' => [Permission::findByName('users.index', 'api')->id]])->assertOk();
});
