<?php

use App\Models\User;
use App\Services\ImportadorLegado;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    baseLegadoDePrueba();
    (new RoleSeeder)->run();

    // La base vieja tiene las mismas tablas y columnas, salvo `grado_anterio_id`; se arma desde las tablas nuevas.
    $tablas = [...ImportadorLegado::TABLAS, ...ImportadorLegado::TABLAS_DE_USUARIOS];

    foreach ($tablas as $tabla => [$clave]) {
        Schema::connection('legado')->create($tabla, function (Blueprint $table) use ($tabla, $clave) {
            foreach (Schema::getColumnListing($tabla) as $columna) {
                $columna = $columna === 'grado_anterior_id' ? 'grado_anterio_id' : $columna;
                match (true) {
                    $columna === $clave => $table->integer($columna)->primary(),
                    // Como en el origen: PostgreSQL no compara `users.id` (entero) con texto.
                    $columna === 'user_id' => $table->integer($columna)->nullable(),
                    default => $table->text($columna)->nullable(),
                };
            }
        });
    }

    Schema::connection('legado')->create('user_audit_logs', function (Blueprint $table) {
        foreach (Schema::getColumnListing('user_audit_logs') as $columna) {
            $columna === 'id' ? $table->integer('id')->primary() : $table->text($columna)->nullable();
        }
    });

    Schema::connection('legado')->create('users', function (Blueprint $table) {
        $table->integer('id')->primary();
        foreach (['name', 'email', 'email_verified_at', 'password', 'remember_token', 'role', 'persona_id', 'grupo_id', 'persona_ascenso_id', 'password_changed_at', 'activated_at', 'created_at', 'updated_at', 'deleted_at'] as $columna) {
            $table->text($columna)->nullable();
        }
    });
});

function usuarioViejo(int $id, string $email, ?string $role, array $extra = []): array
{
    return array_merge([
        'id' => $id, 'name' => "Usuario {$id}", 'email' => $email, 'password' => '$2y$12$hashdeprueba', 'role' => $role,
        'created_at' => '2026-01-01 10:00:00', 'updated_at' => '2026-01-01 10:00:00',
    ], $extra);
}

it('copia las tablas tal cual, con sus ids, y cuenta las anomalías', function () {
    $legado = DB::connection('legado');
    $legado->table('personas_ascenso')->insert([
        ['id' => 7, 'persona_id' => 100, 'nombre_completo' => 'PEREZ JUAN', 'ci' => '123'],
        ['id' => 9, 'persona_id' => 101, 'nombre_completo' => 'GOMEZ ANA', 'ci' => null],
    ]);
    $legado->table('proyeccion_ascenso')->insert([
        ['id' => 1, 'persona_id' => 100, 'gestion' => 2026, 'estado' => 'proceso'],
        ['id' => 2, 'persona_id' => 101, 'gestion' => null, 'estado' => 'postulante'],
    ]);
    $legado->table('ascenso_resultados')->insert([
        ['id' => 1, 'persona_id' => 100, 'gestion' => 2026, 'grado_anterio_id' => 5, 'grado_nuevo_id' => 6, 'estado_ascenso' => 'aaaa'],
    ]);
    $legado->table('control_deudas')->insert([
        ['ctrl_id' => 3, 'ctrl_cod' => 1, 'ctrl_descripcion' => 'MINISTERIO'],
        ['ctrl_id' => 4, 'ctrl_cod' => 2, 'ctrl_descripcion' => 'PRUEBA2'],
    ]);
    $legado->table('verificar_deudas')->insert([
        ['ver_id' => 1, 'persona_id' => 100, 'ctrl_id' => 3, 'ver_anio' => 2026, 'ver_estado' => 'Sin Observaciones', 'ver_fecha' => '2026-05-01 10:00:00'],
    ]);

    $resultado = app(ImportadorLegado::class)->importar();

    foreach ($resultado['conteos'] as $tabla => $conteo) {
        expect($conteo['importado'])->toBe($conteo['origen'], $tabla);
    }
    expect($resultado['conteos']['personas_ascenso']['importado'])->toBe(2)
        ->and(DB::table('personas_ascenso')->where('persona_id', 101)->value('id'))->toBe(9)
        ->and(DB::table('proyeccion_ascenso')->whereNull('gestion')->count())->toBe(1)
        ->and((int) DB::table('ascenso_resultados')->value('grado_anterior_id'))->toBe(5)
        ->and($resultado['correcciones'])->toHaveKeys([
            'proyeccion_ascenso: filas sin gestión (copiadas tal cual)',
            'personas_ascenso: filas sin CI (copiadas tal cual)',
            'control_deudas: filas de prueba («PRUEBA» en la descripción)',
            'ascenso_resultados: estado de ascenso de prueba (solo letras «a»)',
        ]);
});

it('se puede repetir sin duplicar filas', function () {
    DB::connection('legado')->table('personas_ascenso')->insert([['id' => 1, 'persona_id' => 100, 'ci' => '1']]);
    DB::connection('legado')->table('users')->insert(usuarioViejo(5, 'jefe@emi.edu.bo', 'JEFE_ASCENSOS'));

    app(ImportadorLegado::class)->importar();
    app(ImportadorLegado::class)->importar();

    expect(DB::table('personas_ascenso')->count())->toBe(1)
        ->and(User::where('email', 'jefe@emi.edu.bo')->count())->toBe(1);
});

it('importa los usuarios de la institución y los militares activados, con su rol, y deja fuera las cuentas militares sin activar', function () {
    $legado = DB::connection('legado');
    $legado->table('personas_ascenso')->insert([['id' => 50, 'persona_id' => 1081, 'ci' => '1'], ['id' => 51, 'persona_id' => 1082, 'ci' => '2']]);
    foreach ([
        usuarioViejo(1, 'superadmin', 'SUPERADMIN'),
        usuarioViejo(2, ' Admin@Emi.edu.bo ', 'ADMIN_INSTITUCION'),
        usuarioViejo(3, 'baja@emi.edu.bo', 'ENCARGADO_GRUPO', ['deleted_at' => '2026-03-01 08:00:00']),
        usuarioViejo(4, 'sin.rol@emi.edu.bo', null),
        usuarioViejo(795, 'militar@gmail.com', 'MILITAR', ['persona_id' => 1081, 'persona_ascenso_id' => 50, 'activated_at' => '2026-11-19 09:00:00', 'password_changed_at' => '2026-11-19 09:00:00']),
        usuarioViejo(796, 'SANCHEZ', 'MILITAR', ['persona_id' => 1082, 'persona_ascenso_id' => 51]),
    ] as $usuario) {
        $legado->table('users')->insert($usuario);
    }
    $legado->table('usuario_grupos')->insert([['id' => 1, 'user_id' => 3, 'grupo_id' => 7], ['id' => 2, 'user_id' => 3, 'grupo_id' => 23]]);
    $legado->table('user_audit_logs')->insert([
        ['id' => 1, 'actor_user_id' => 1, 'target_user_id' => 796, 'event' => 'updated', 'gestion' => 2026, 'target_email' => 'SANCHEZ'],
    ]);

    // El SuperAdmin de este sistema usa el id 1, que también es de un usuario del sistema anterior.
    $nuevo = User::factory()->create(['email' => 'superadmin@emi.edu.bo']);
    $nuevo->forceFill(['id' => 1])->save();
    $nuevo->assignRole(Role::findByName('SuperAdmin', 'api'));

    $resultado = app(ImportadorLegado::class)->importar();

    expect(User::withTrashed()->count())->toBe(6) // 5 importados + el SuperAdmin del sistema nuevo
        ->and(User::withTrashed()->where('email', 'sanchez')->exists())->toBeFalse()
        ->and(User::find(1)->email)->toBe('superadmin@legado.invalid')
        ->and(User::find(1)->hasRole('SuperAdmin'))->toBeTrue()
        ->and(User::find(2)->email)->toBe('admin@emi.edu.bo')
        ->and(User::withTrashed()->find(3)->trashed())->toBeTrue()
        ->and(User::withTrashed()->find(3)->hasRole('encargado_grupo'))->toBeTrue()
        ->and(User::find(4)->roles)->toHaveCount(0)
        ->and(User::find(795)->hasRole('militar'))->toBeTrue()
        ->and(User::where('email', 'superadmin@emi.edu.bo')->first()->hasRole('SuperAdmin'))->toBeTrue()
        ->and(DB::table('cuentas_militares')->where('user_id', 795)->value('persona_id'))->toBe(1081)
        ->and(DB::table('usuario_grupos')->where('user_id', 3)->pluck('grupo_id')->map(fn ($g) => (int) $g)->all())->toBe([7, 23])
        ->and(DB::table('user_audit_logs')->value('target_user_id'))->toBeNull()
        ->and(DB::table('user_audit_logs')->value('target_email'))->toBe('SANCHEZ')
        ->and($resultado['conteos']['users'])->toBe(['origen' => 5, 'importado' => 5])
        ->and($resultado['correcciones'])->toHaveKeys([
            'users: cuentas MILITAR sin activar no importadas (filas generadas con el apellido como correo)',
            'users: el ingreso no era un correo, se usó uno con @legado.invalid',
            'users: sin rol (importado sin rol)',
        ]);
});
