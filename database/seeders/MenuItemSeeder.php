<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Menú real del sistema. No usa la factory: sus valores aleatorios (active, icon, url)
 * podían dejar entradas ocultas o con datos de relleno.
 */
class MenuItemSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = Role::where('name', 'SuperAdmin')->firstOrFail();
        $administrador = Role::where('name', 'administrador')->firstOrFail();
        $responsable = Role::where('name', 'responsable')->firstOrFail();
        $operador = Role::where('name', 'operador')->firstOrFail();
        $propios = Role::whereIn('name', ['admin_institucion', 'jefe_ascensos', 'encargado_grado', 'encargado_grupo', 'militar'])->pluck('id')->all();
        $todos = [$superAdmin->id, $administrador->id, $responsable->id, $operador->id, ...$propios];

        // Administración — SuperAdmin y administrador. Agrupado como en Vuexy:
        // "Usuarios > Lista" y "Roles y permisos > Roles / Permisos".
        // Los hijos heredan los roles del grupo; el frontend oculta los que exigen un permiso que el usuario no tiene
        // (por ejemplo "Permisos" para el administrador).
        $administracion = $this->entrada('Administración', null, 'settings', 1);

        $usuarios = $this->entrada('Usuarios', null, 'user', 1, $administracion);
        $this->entrada('Lista', '/administracion/usuarios', null, 1, $usuarios);

        $rolesYPermisos = $this->entrada('Roles y permisos', null, 'shield', 2, $administracion);
        $this->entrada('Roles', '/administracion/roles', null, 1, $rolesYPermisos);
        $this->entrada('Permisos', '/administracion/permisos', null, 2, $rolesYPermisos);

        // Solo la ve quien tiene `menu_items.index` (el SuperAdmin): el frontend oculta la entrada a los demás.
        $this->entrada('Menú del sistema', '/administracion/menu', 'list', 3, $administracion);

        $administracion->roles()->attach([$superAdmin->id, $administrador->id]);

        // Inicio — todos los roles. Los módulos de trabajo de cada sistema se agregan después, con su orden.
        $this->entrada('Inicio', '/inicio', 'home', 2)->roles()->attach($todos);
        $this->call(MenuDeudasSeeder::class);
        $this->call(MenuAscensosSeeder::class);
        $this->call(MenuReglamentoSeeder::class);
    }

    private function entrada(string $label, ?string $url, ?string $icon, int $order, ?MenuItem $padre = null): MenuItem
    {
        return MenuItem::query()->create([
            'label' => $label,
            'url' => $url,
            'icon' => $icon,
            'order' => $order,
            'active' => true,
            'parent_id' => $padre?->id,
        ]);
    }
}
