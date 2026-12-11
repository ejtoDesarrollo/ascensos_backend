<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Módulos con sus acciones. Cada sistema agrega aquí los suyos: siempre exactamente las 5 acciones CRUD
     * (ver tests/Unit/PermissionSeederTest.php).
     *
     * @var array<string, array<string>>
     */
    protected array $permissions = [
        'users' => ['index', 'show', 'create', 'edit', 'delete'],
        'menu_items' => ['index', 'show', 'create', 'edit', 'delete'],
        'roles' => ['index', 'show', 'create', 'edit', 'delete'],
        'permissions' => ['index', 'show', 'create', 'edit', 'delete'],
        'archivos' => ['index', 'show', 'create', 'edit', 'delete'],
        // Ascensos
        'areas' => ['index', 'show', 'create', 'edit', 'delete'],
        'documentos' => ['index', 'show', 'create', 'edit', 'delete'],
        'reglamentos' => ['index', 'show', 'create', 'edit', 'delete'],
        'tipo_requisitos' => ['index', 'show', 'create', 'edit', 'delete'],
        'matriz_requisitos' => ['index', 'show', 'create', 'edit', 'delete'],
        'control_deudas' => ['index', 'show', 'create', 'edit', 'delete'],
        'verificar_deudas' => ['index', 'show', 'create', 'edit', 'delete'],
        'usuarios_grupos' => ['index', 'show', 'create', 'edit', 'delete'],
        'proyecciones' => ['index', 'show', 'create', 'edit', 'delete'],
    ];

    /**
     * Permisos que no son CRUD (por ejemplo `certificados.aprobar`). Se declaran aparte para que `$permissions`
     * siga la convención de 5 acciones por módulo.
     *
     * @var array<string>
     */
    public const ADICIONALES = [
        'personas_ascenso.index',
        'sincronizacion.ejecutar',
        'cuentas_militares.administrar',
        'auditoria_usuarios.index',
        'deudas.consultar',
        'convocatoria.index',
        'convocatoria.procesar',
        'convocatoria.resolver',
        'dashboard_jefe_ascensos.ver',
        'dashboard_encargado_grado.ver',
    ];

    /**
     * Permisos de los roles propios de Ascensos. El SuperAdmin y el administrador reciben todos los demás arriba.
     *
     * @var array<string, array<string>>
     */
    protected array $permisosPorRol = [
        'admin_institucion' => [
            'control_deudas.index', 'control_deudas.show',
            'verificar_deudas.index', 'verificar_deudas.show', 'verificar_deudas.create', 'verificar_deudas.edit', 'verificar_deudas.delete',
            'deudas.consultar',
        ],
        'jefe_ascensos' => [
            'dashboard_jefe_ascensos.ver', 'personas_ascenso.index',
            'proyecciones.index', 'proyecciones.show', 'proyecciones.create', 'proyecciones.edit', 'proyecciones.delete',
            'convocatoria.index', 'convocatoria.procesar', 'convocatoria.resolver',
            'reglamentos.index', 'reglamentos.show',
            'sincronizacion.ejecutar',
        ],
        'encargado_grado' => [
            'dashboard_encargado_grado.ver',
            'usuarios_grupos.index', 'usuarios_grupos.show', 'usuarios_grupos.create', 'usuarios_grupos.edit',
        ],
        'encargado_grupo' => [
            'dashboard_encargado_grado.ver',
            'usuarios_grupos.index', 'usuarios_grupos.delete',
        ],
        'militar' => ['deudas.consultar'],
    ];

    public function run(): void
    {
        // Los catálogos registrados en config/catalogos.php tienen los permisos de su tabla.
        $catalogos = collect(config('catalogos'))
            ->mapWithKeys(fn (string $modelo) => [(new $modelo)->getTable() => ['index', 'show', 'create', 'edit', 'delete']])
            ->all();

        foreach ($this->permissions + $catalogos as $module => $actions) {
            foreach ($actions as $action) {
                Permission::firstOrCreate([
                    'name' => "{$module}.{$action}",
                    'guard_name' => 'api',
                ]);
            }
        }

        foreach (self::ADICIONALES as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'api']);
        }

        $todos = Permission::where('guard_name', 'api')->pluck('name');

        Role::findByName('SuperAdmin', 'api')->syncPermissions($todos);

        // Administrador: todo, salvo la configuración técnica del menú y la edición de permisos y de roles (solo el SuperAdmin). Puede *leer* los permisos
        // porque la pantalla de roles los necesita para dibujar la matriz.
        Role::findByName('administrador', 'api')->syncPermissions(
            $todos->reject(fn (string $p) => str_starts_with($p, 'menu_items.') || in_array($p, ['permissions.create', 'permissions.edit', 'permissions.delete', 'roles.create', 'roles.edit', 'roles.delete'], true))
        );

        // `responsable` y `operador` empiezan sin permisos: cada sistema les asigna los de sus módulos de trabajo.
        Role::findByName('responsable', 'api')->syncPermissions([]);
        Role::findByName('operador', 'api')->syncPermissions([]);

        foreach ($this->permisosPorRol as $rol => $permisos) {
            Role::findByName($rol, 'api')->syncPermissions($permisos);
        }
    }
}
