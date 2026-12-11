<?php

use App\Models\MenuItem;
use Database\Seeders\MenuItemSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RoleSeeder::class, PermissionSeeder::class, MenuItemSeeder::class]);
});

it('devuelve al operador solo el menú de su rol', function () {
    Passport::actingAs(usuarioConRol('operador'));

    $this->getJson('/api-v1/auth/menu')->assertOk()->assertJsonPath('data.*.label', ['Inicio']);
});

it('pone Administración primero, agrupada como en Vuexy, para el administrador', function () {
    Passport::actingAs(usuarioConRol('administrador'));

    $menu = collect($this->getJson('/api-v1/auth/menu')->assertOk()->json('data'));

    expect($menu->pluck('label')->all())->toBe(['Administración', 'Inicio', 'Gestión de deudas', 'Proceso de ascensos', 'Reglamento']);

    $administracion = collect($menu->first()['children']);
    // «Menú del sistema» llega en el árbol del administrador, pero el frontend la oculta: la ruta exige `menu_items.index` (solo el SuperAdmin).
    expect($administracion->pluck('label')->all())->toBe(['Usuarios', 'Roles y permisos', 'Menú del sistema'])
        ->and($administracion->firstWhere('label', 'Usuarios')['children'][0])->toMatchArray(['label' => 'Lista', 'url' => '/administracion/usuarios'])
        ->and(collect($administracion->firstWhere('label', 'Roles y permisos')['children'])->pluck('url')->all())
        ->toBe(['/administracion/roles', '/administracion/permisos']);
});

it('oculta entradas inactivas en cualquier nivel', function () {
    MenuItem::where('label', 'Permisos')->update(['active' => false]);
    Passport::actingAs(usuarioConRol('administrador'));

    $menu = collect($this->getJson('/api-v1/auth/menu')->assertOk()->json('data'));
    $roles = collect($menu->first()['children'])->firstWhere('label', 'Roles y permisos');

    expect(collect($roles['children'])->pluck('label')->all())->toBe(['Roles']);
});

it('exige autenticación', function () {
    $this->getJson('/api-v1/auth/menu')->assertUnauthorized();
});

it('mantiene la administración del menú restringida', function () {
    Passport::actingAs(usuarioConRol('operador'));

    $this->getJson('/api-v1/menu-items')->assertForbidden();
});
