<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * SuperAdmin es el rol técnico; administrador, responsable y operador son los roles de trabajo de la base
     * (el frontend y las pruebas los esperan con estos nombres). Los cinco siguientes son los roles propios de
     * Ascensos (antes la columna `users.role`: ADMIN_INSTITUCION, JEFE_ASCENSOS, ENCARGADO_GRADO, ENCARGADO_GRUPO y MILITAR).
     *
     * @var array<string>
     */
    protected array $roles = [
        'SuperAdmin',
        'administrador',
        'responsable',
        'operador',
        'admin_institucion',
        'jefe_ascensos',
        'encargado_grado',
        'encargado_grupo',
        'militar',
    ];

    public function run(): void
    {
        foreach ($this->roles as $role) {
            Role::firstOrCreate([
                'name' => $role,
                'guard_name' => 'api',
            ]);
        }
    }
}
