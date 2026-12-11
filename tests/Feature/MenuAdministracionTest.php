<?php

use App\Models\MenuItem;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class]);
    $this->operador = Role::findByName('operador', 'api');
});

function entrada(string $label, array $extra = []): MenuItem
{
    // Con `+` gana el lado izquierdo: los valores por defecto van a la derecha para que `$extra` los pueda cambiar.
    return MenuItem::query()->create($extra + ['label' => $label, 'order' => 1, 'active' => true]);
}

it('lista todas las entradas en plano, también las inactivas, con sus roles', function () {
    Passport::actingAs(usuarioConRol('SuperAdmin'));

    $grupo = entrada('Grupo', ['icon' => 'folder']);
    $grupo->roles()->attach($this->operador);
    entrada('Hija inactiva', ['url' => '/x', 'parent_id' => $grupo->id, 'active' => false]);

    $filas = $this->getJson('/api-v1/menu-items?plano=1')->assertOk()->json('data');

    expect(collect($filas)->pluck('label')->all())->toBe(['Grupo', 'Hija inactiva'])
        ->and($filas[0]['roles'][0]['name'])->toBe('operador')
        ->and($filas[1]['active'])->toBeFalse();
});

it('solo el SuperAdmin administra el menú', function () {
    Passport::actingAs(usuarioConRol('administrador'));

    $this->getJson('/api-v1/menu-items?plano=1')->assertForbidden();
    $this->postJson('/api-v1/menu-items', ['label' => 'Nueva'])->assertForbidden();
});

it('crea una entrada con roles y la devuelve con ellos', function () {
    Passport::actingAs(usuarioConRol('SuperAdmin'));

    $this->postJson('/api-v1/menu-items', ['label' => 'Informes', 'url' => '/informes', 'icon' => 'chart', 'order' => 7, 'roles' => [$this->operador->id]])
        ->assertCreated()
        ->assertJsonPath('data.label', 'Informes')
        ->assertJsonPath('data.roles.0.name', 'operador');

    expect(MenuItem::where('label', 'Informes')->first()->roles->pluck('name')->all())->toBe(['operador']);
});

it('edita una entrada y cambia sus roles', function () {
    Passport::actingAs(usuarioConRol('SuperAdmin'));
    $entrada = entrada('Antes');
    $entrada->roles()->attach($this->operador);

    $this->putJson("/api-v1/menu-items/{$entrada->id}", ['label' => 'Después', 'active' => false, 'roles' => []])
        ->assertOk()->assertJsonPath('data.label', 'Después')->assertJsonPath('data.roles', []);

    expect($entrada->fresh()->active)->toBeFalse()->and($entrada->roles()->count())->toBe(0);
});

it('no deja que una entrada cuelgue de sí misma ni de una de sus descendientes', function () {
    Passport::actingAs(usuarioConRol('SuperAdmin'));
    $abuelo = entrada('Abuelo');
    $hijo = entrada('Hijo', ['parent_id' => $abuelo->id]);
    $nieto = entrada('Nieto', ['parent_id' => $hijo->id]);

    $this->putJson("/api-v1/menu-items/{$abuelo->id}", ['parent_id' => $abuelo->id])->assertUnprocessable()->assertJsonValidationErrors('parent_id');
    $this->putJson("/api-v1/menu-items/{$abuelo->id}", ['parent_id' => $nieto->id])->assertUnprocessable()->assertJsonValidationErrors('parent_id');
    $this->putJson("/api-v1/menu-items/{$nieto->id}", ['parent_id' => $abuelo->id])->assertOk();
});

it('no elimina un grupo con entradas dentro, pero sí una entrada sin hijas', function () {
    Passport::actingAs(usuarioConRol('SuperAdmin'));
    $grupo = entrada('Grupo');
    $hija = entrada('Hija', ['parent_id' => $grupo->id]);

    $this->deleteJson("/api-v1/menu-items/{$grupo->id}")->assertStatus(409)
        ->assertJsonPath('message', fn (string $m) => str_contains($m, 'Grupo') && str_contains($m, 'entradas dentro'));

    $this->deleteJson("/api-v1/menu-items/{$hija->id}")->assertNoContent();
    $this->deleteJson("/api-v1/menu-items/{$grupo->id}")->assertNoContent();
});

it('una entrada desactivada deja de aparecer en el menú del usuario', function () {
    $operador = usuarioConRol('operador');
    $visible = entrada('Visible', ['url' => '/v']);
    $oculta = entrada('Oculta', ['url' => '/o', 'active' => false]);
    $visible->roles()->attach($this->operador);
    $oculta->roles()->attach($this->operador);

    Passport::actingAs($operador);

    expect($this->getJson('/api-v1/auth/menu')->assertOk()->json('data.*.label'))->toBe(['Visible']);
});
