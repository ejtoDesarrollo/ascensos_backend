<?php

namespace App\Services;

use App\Models\User;
use App\Services\Importador\ImportadorBase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Importa los datos de la base `ascenso` (sistema anterior) al modelo nuevo.
 *
 * - Lee la conexión `legado` en modo solo lectura.
 * - Vacía y vuelve a llenar las tablas de negocio, así que se puede ejecutar varias veces.
 * - Copia fiel: conserva los ids y no corrige ni descarta filas; lo raro se cuenta como anomalía para que el área decida.
 *
 * Usuarios: se importan los de la institución (cualquier rol salvo MILITAR) y los militares que activaron su cuenta. Las ~10.000
 * cuentas MILITAR sin activar no son cuentas: eran filas generadas del padrón con el apellido en el campo `email`; la cuenta se
 * crea cuando la persona se activa.
 */
class ImportadorLegado extends ImportadorBase
{
    /**
     * Tablas que se copian tal cual, en el orden en que se llenan (cada una apunta a las anteriores): tabla => [clave primaria,
     * columnas que cambian de nombre (nueva => vieja)]. El resto de columnas se copia con el mismo nombre.
     *
     * @var array<string, array{0: string, 1: array<string, string>}>
     */
    public const TABLAS = [
        'personas_ascenso' => ['id', []],
        'regla_ascenso' => ['id', []],
        'proyeccion_ascenso' => ['id', []],
        'ascenso_resultados' => ['id', ['grado_anterior_id' => 'grado_anterio_id']],
        'control_deudas' => ['ctrl_id', []],
        'verificar_deudas' => ['ver_id', []],
        'convocatorias_gestion' => ['id', []],
        'disciplinas_exmfis' => ['id', []],
        'configuracion_exmfis' => ['id', []],
        'evaluacion_parametros' => ['id', []],
        'evaluacion_valores' => ['id', []],
        'examen_intelectual' => ['id', []],
        'examen_fisico' => ['id', []],
    ];

    /** Tablas que dependen de los usuarios importados: se copian después de ellos. */
    public const TABLAS_DE_USUARIOS = [
        'usuario_grupos' => ['id', []],
        'usuario_control_deudas' => ['id', []],
    ];

    /** Rol del sistema anterior (`users.role`) => rol de Spatie. */
    public const ROLES = [
        'SUPERADMIN' => 'SuperAdmin',
        'ADMIN_INSTITUCION' => 'admin_institucion',
        'JEFE_ASCENSOS' => 'jefe_ascensos',
        'ENCARGADO_GRADO' => 'encargado_grado',
        'ENCARGADO_GRUPO' => 'encargado_grupo',
        'MILITAR' => 'militar',
    ];

    protected function tablasAVaciar(): array
    {
        return [
            'user_audit_logs',
            ...array_keys(self::TABLAS_DE_USUARIOS),
            'cuentas_militares',
            ...array_reverse(array_keys(self::TABLAS)),
        ];
    }

    protected function tablasConId(): array
    {
        return ['users', 'user_audit_logs', ...array_keys(self::TABLAS_DE_USUARIOS), 'cuentas_militares'];
    }

    protected function ejecutar(): void
    {
        foreach (self::TABLAS as $tabla => [$clave, $renombres]) {
            ($this->informar)($tabla);
            $this->copiar($tabla, $clave, $renombres);
        }

        ($this->informar)('users y roles');
        $this->importarUsuarios();

        foreach (self::TABLAS_DE_USUARIOS as $tabla => [$clave, $renombres]) {
            ($this->informar)($tabla);
            $this->copiar($tabla, $clave, $renombres);
        }

        ($this->informar)('user_audit_logs');
        $this->importarAuditoria();

        $this->sincronizarSecuencias();
        $this->anomalias();
    }

    /**
     * @param  array<string, string>  $renombres  columna nueva => columna vieja
     */
    private function copiar(string $tabla, string $clave, array $renombres): void
    {
        $columnas = DB::getSchemaBuilder()->getColumnListing($tabla);
        $importadas = 0;

        foreach ($this->legado->table($tabla)->orderBy($clave)->cursor()->chunk(self::LOTE) as $lote) {
            $filas = $lote->map(function (object $fila) use ($columnas, $renombres): array {
                $copia = [];

                foreach ($columnas as $columna) {
                    $origen = $renombres[$columna] ?? $columna;
                    $copia[$columna] = $fila->{$origen} ?? null;
                }

                return $copia;
            })->all();

            $this->insertar($tabla, $filas);
            $importadas += count($filas);
        }

        $this->contar($tabla, $this->legado->table($tabla)->count(), $importadas);
    }

    /**
     * Usuarios de la institución y militares activados, con sus ids, su contraseña (ya cifrada) y su rol. Los dados de baja se
     * importan con borrado lógico. El SuperAdmin del sistema nuevo no es de ese sistema: si su id lo usa un usuario del anterior, pasa
     * al id siguiente al mayor.
     */
    private function importarUsuarios(): void
    {
        $origen = $this->legado->table('users')->where(fn ($q) => $q->whereNull('role')->orWhere('role', '!=', 'MILITAR')->orWhereNotNull('activated_at'));
        $usuarios = (clone $origen)->orderBy('id')->get();
        $idsLegado = $usuarios->pluck('id')->map(fn ($id) => (int) $id)->all();

        $this->moverSuperAdmin($idsLegado, max([0, $this->legado->table('users')->max('id'), ...$idsLegado]) + 1);

        // Para poder repetir la importación: se quitan los usuarios de la anterior (el correo puede haber cambiado) y sus roles.
        DB::table('model_has_roles')->where('model_type', User::class)->whereIn('model_id', $idsLegado)->delete();
        DB::table('users')->whereIn('id', $idsLegado)->delete();

        $vistos = ['superadmin@emi.edu.bo' => true];

        foreach ($usuarios as $u) {
            $email = $this->correo($u, $vistos);
            $vistos[$email] = true;

            DB::table('users')->insert([
                'id' => (int) $u->id,
                'name' => $u->name,
                'email' => $email,
                'email_verified_at' => $u->email_verified_at,
                'password' => $u->password,
                'remember_token' => $u->remember_token,
                'created_at' => $u->created_at,
                'updated_at' => $u->updated_at,
                'deleted_at' => $u->deleted_at,
            ]);

            $rol = self::ROLES[$u->role] ?? null;

            if ($rol === null) {
                $this->corregir('users: sin rol (importado sin rol)');
            } else {
                User::withTrashed()->findOrFail((int) $u->id)->assignRole(Role::findByName($rol, 'api'));
            }

            if ($u->role === 'MILITAR') {
                DB::table('cuentas_militares')->insert([
                    'user_id' => (int) $u->id,
                    'persona_id' => (int) $u->persona_id,
                    'activated_at' => $u->activated_at,
                    'password_changed_at' => $u->password_changed_at,
                    'created_at' => $u->created_at,
                    'updated_at' => $u->updated_at,
                ]);
            }
        }

        $this->contar('users', $usuarios->count(), DB::table('users')->whereIn('id', $idsLegado)->count());
        $this->contar('cuentas_militares', $usuarios->where('role', 'MILITAR')->count(), DB::table('cuentas_militares')->count());
    }

    /**
     * El sistema anterior ingresaba con cualquier texto en `email` y comparaba sin mayúsculas ni espacios. Aquí el ingreso exige un
     * correo, así que se normaliza y, si no lo es, se arma uno con `@legado.invalid` (el área debe darle uno real).
     *
     * @param  array<string, true>  $vistos
     */
    private function correo(object $usuario, array $vistos): string
    {
        $original = (string) $usuario->email;
        $email = Str::lower(trim($original));

        if ($email !== $original) {
            $this->corregir('users: correo con mayúsculas o espacios, normalizado');
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->corregir('users: el ingreso no era un correo, se usó uno con @legado.invalid');
            $email = (Str::slug($email) ?: 'usuario').'@legado.invalid';
        }

        if (isset($vistos[$email])) {
            $this->corregir('users: correo repetido, se agregó el id');
            $email = Str::before($email, '@').'.'.$usuario->id.'@'.Str::after($email, '@');
        }

        return $email;
    }

    /** @param  array<int, int>  $idsLegado */
    private function moverSuperAdmin(array $idsLegado, int $nuevoId): void
    {
        $super = DB::table('users')->where('email', 'superadmin@emi.edu.bo')->first();

        if (! $super || ! in_array((int) $super->id, $idsLegado, true)) {
            return;
        }

        DB::table('users')->where('id', $super->id)->update(['id' => $nuevoId]);
        DB::table('model_has_roles')->where('model_type', User::class)->where('model_id', $super->id)->update(['model_id' => $nuevoId]);
        DB::table('model_has_permissions')->where('model_type', User::class)->where('model_id', $super->id)->update(['model_id' => $nuevoId]);
        DB::table('oauth_access_tokens')->where('user_id', (string) $super->id)->delete();
        $this->corregir('users: el SuperAdmin del sistema nuevo pasó de id '.$super->id.' a '.$nuevoId.' (el id lo usa un usuario del sistema anterior)');
    }

    /**
     * Historial de cambios en las cuentas. Si el usuario afectado era una cuenta militar sin activar (no se importa), el id queda
     * vacío; su nombre, correo y rol siguen guardados en la propia fila.
     */
    private function importarAuditoria(): void
    {
        $existentes = DB::table('users')->pluck('id')->flip();
        $columnas = DB::getSchemaBuilder()->getColumnListing('user_audit_logs');
        $filas = [];

        foreach ($this->legado->table('user_audit_logs')->orderBy('id')->get() as $fila) {
            $copia = [];

            foreach ($columnas as $columna) {
                $copia[$columna] = $fila->{$columna} ?? null;
            }

            foreach (['actor_user_id', 'target_user_id'] as $referencia) {
                if ($copia[$referencia] !== null && ! isset($existentes[(int) $copia[$referencia]])) {
                    $this->corregir("user_audit_logs: {$referencia} de una cuenta no importada, queda vacío");
                    $copia[$referencia] = null;
                }
            }

            $filas[] = $copia;
        }

        $this->insertar('user_audit_logs', $filas);
        $this->contar('user_audit_logs', $this->legado->table('user_audit_logs')->count(), count($filas));
    }

    /** Las claves se importan tal cual, así que la secuencia de cada tabla con otra clave se pone después del mayor id. */
    private function sincronizarSecuencias(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ([...self::TABLAS, ...self::TABLAS_DE_USUARIOS] as $tabla => [$clave]) {
            DB::statement(
                "SELECT setval(pg_get_serial_sequence(?, ?), COALESCE((SELECT MAX(\"{$clave}\") FROM \"{$tabla}\"), 0) + 1, false)",
                [$tabla, $clave]
            );
        }
    }

    /** Cuenta lo raro que se copió tal cual, para que el área decida qué hacer con eso. */
    private function anomalias(): void
    {
        $this->sumar('proyeccion_ascenso: filas sin gestión (copiadas tal cual)', DB::table('proyeccion_ascenso')->whereNull('gestion')->count());
        $this->sumar('personas_ascenso: filas sin CI (copiadas tal cual)', DB::table('personas_ascenso')->whereNull('ci')->count());
        $this->sumar('control_deudas: filas de prueba («PRUEBA» en la descripción)', DB::table('control_deudas')->where('ctrl_descripcion', 'like', '%PRUEBA%')->count());
        $this->sumar('control_deudas: códigos repetidos (filas con un código que aparece más de una vez)', DB::table('control_deudas')
            ->whereIn('ctrl_cod', DB::table('control_deudas')->select('ctrl_cod')->whereNotNull('ctrl_cod')->groupBy('ctrl_cod')->havingRaw('count(*) > 1'))->count());
        $this->sumar('ascenso_resultados: estado de ascenso de prueba (solo letras «a»)', DB::table('ascenso_resultados')->where('estado_ascenso', 'like', 'aa%')->count());
        $this->sumar('users: cuentas MILITAR sin activar no importadas (filas generadas con el apellido como correo)', $this->legado->table('users')->where('role', 'MILITAR')->whereNull('activated_at')->count());
        $this->sumar('users: grupo_id propio no importado (ya cubierto por usuario_grupos)', $this->legado->table('users')->whereNotNull('grupo_id')
            ->whereIn('id', $this->legado->table('usuario_grupos')->select('user_id'))->count());
    }

    private function sumar(string $detalle, int $filas): void
    {
        if ($filas > 0) {
            $this->correcciones[$detalle] = $filas;
        }
    }
}
