<?php

namespace Database\Seeders;

use App\Models\MenuItem;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Entrada «Proceso de ascensos» del menú. Se puede repetir sin duplicar (la llama MenuItemSeeder y también se ejecuta sola en una base ya sembrada).
 * El grupo lleva los roles que entran a alguna de sus pantallas; cada enlace se muestra solo a quien tiene el permiso de su pantalla.
 */
class MenuAscensosSeeder extends Seeder
{
    public function run(): void
    {
        $grupo = MenuItem::firstOrCreate(['label' => 'Proceso de ascensos', 'parent_id' => null], ['icon' => 'trending', 'order' => 4, 'active' => true]);

        $enlaces = [
            ['Proyección de ascensos', '/ascensos/proyeccion', 1],
            ['Convocatoria', '/ascensos/convocatoria', 2],
            ['Reglamentos', '/ascensos/reglamentos', 3],
            ['Requisitos del reglamento', '/ascensos/requisitos', 4],
        ];

        foreach ($enlaces as [$etiqueta, $url, $orden]) {
            MenuItem::firstOrCreate(['label' => $etiqueta, 'parent_id' => $grupo->id], ['url' => $url, 'order' => $orden, 'active' => true]);
        }

        // Estos enlaces ahora viven en el grupo «Reglamento» (MenuReglamentoSeeder).
        MenuItem::withTrashed()->where('parent_id', $grupo->id)->whereIn('label', ['Reglamentos', 'Requisitos del reglamento'])->forceDelete();

        $grupo->roles()->syncWithoutDetaching(
            Role::where('guard_name', 'api')->whereIn('name', ['SuperAdmin', 'administrador', 'jefe_ascensos'])->pluck('id')
        );
    }
}
