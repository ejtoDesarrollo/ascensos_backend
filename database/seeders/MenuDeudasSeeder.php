<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Entrada «Gestión de deudas» del menú. Se puede repetir sin duplicar (la llama MenuItemSeeder y también se ejecuta sola en una base ya sembrada).
 * El grupo lleva los roles que entran a alguna de sus pantallas; cada enlace se muestra solo a quien tiene el permiso de su pantalla.
 */
class MenuDeudasSeeder extends Seeder
{
    public function run(): void
    {
        $grupo = MenuItem::firstOrCreate(['label' => 'Gestión de deudas', 'parent_id' => null], ['icon' => 'receipt', 'order' => 3, 'active' => true]);

        $enlaces = [
            ['Consulta de deudas', '/deudas/consulta', 1],
            ['Verificación de deudas', '/deudas/verificacion', 2],
            ['Controles de deuda', '/deudas/controles', 3],
        ];

        foreach ($enlaces as [$etiqueta, $url, $orden]) {
            MenuItem::firstOrCreate(['label' => $etiqueta, 'parent_id' => $grupo->id], ['url' => $url, 'order' => $orden, 'active' => true]);
        }

        $grupo->roles()->syncWithoutDetaching(
            Role::where('guard_name', 'api')->whereIn('name', ['SuperAdmin', 'administrador', 'admin_institucion', 'militar'])->pluck('id')
        );
    }
}
