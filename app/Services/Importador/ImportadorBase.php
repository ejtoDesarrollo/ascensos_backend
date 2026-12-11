<?php

namespace App\Services\Importador;

use App\Support\Secuencias;
use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Base de los importadores del sistema anterior (`php artisan legado:importar`).
 *
 * - Lee la conexión `legado` en modo solo lectura.
 * - Vacía y vuelve a llenar las tablas de negocio dentro de una transacción, así que se puede repetir.
 * - Cuenta lo que hay en el origen y lo que quedó importado (`contar`) y lo que se corrigió (`corregir`).
 *
 * Cada sistema crea `App\Services\ImportadorLegado` que extiende esta clase y declara qué vaciar y qué importar.
 */
abstract class ImportadorBase
{
    protected const LOTE = 500;

    protected Connection $legado;

    /** @var array<string, array<int, true>> ids existentes por tabla nueva, para validar llaves foráneas */
    protected array $ids = [];

    /** @var array<string, int> email (minúsculas) => id de users, para mapear la auditoría */
    protected array $usuariosPorEmail = [];

    /** @var array<string, int> contadores de correcciones y anomalías */
    protected array $correcciones = [];

    /** @var array<string, array{origen: int, importado: int}> */
    protected array $conteos = [];

    /** @var callable(string): void */
    protected $informar;

    /**
     * Tablas de negocio a vaciar antes de importar, las que dependen de otras primero.
     *
     * @return array<int, string>
     */
    abstract protected function tablasAVaciar(): array;

    /**
     * Tablas cuyos ids se importan tal cual: después se sincroniza su secuencia en PostgreSQL.
     *
     * @return array<int, string>
     */
    abstract protected function tablasConId(): array;

    /** Importa las tablas, en orden. Se ejecuta dentro de la transacción. */
    abstract protected function ejecutar(): void;

    /**
     * @param  callable(string): void|null  $informar  recibe mensajes de avance
     * @return array{conteos: array<string, array{origen: int, importado: int}>, correcciones: array<string, int>}
     */
    public function importar(?callable $informar = null): array
    {
        $this->informar = $informar ?? fn (string $mensaje) => null;
        $this->legado = DB::connection('legado');

        if ($this->legado->getDriverName() === 'pgsql') {
            $this->legado->statement('SET default_transaction_read_only = on');
        }

        DB::transaction(function (): void {
            $this->vaciar();
            $this->ejecutar();
            Secuencias::sincronizar(...$this->tablasConId());
        });

        ksort($this->correcciones);

        return ['conteos' => $this->conteos, 'correcciones' => $this->correcciones];
    }

    /** Descripción de lo que se vacía, para la pregunta de confirmación del comando. */
    public function descripcion(): string
    {
        return implode(', ', $this->tablasAVaciar());
    }

    /**
     * Vacía las tablas indicadas, las más rápido posible y sin llevarse nada que no esté en la lista.
     * - Lo que se puede, con un solo TRUNCATE (sin CASCADE): con DELETE, PostgreSQL recorre fila por fila las llaves foráneas y, si la
     *   columna hija no tiene índice, cada fila borrada recorre entera la tabla hija (minutos en safiejto al repetir la importación).
     * - Una tabla que otra, fuera de la lista, referencia (por ejemplo `users` apunta a `reparticiones`) no se puede truncar sin llevarse
     *   a la otra: esa se vacía con DELETE, que respeta lo que diga la llave foránea (SET NULL, etc.).
     * Es transaccional: si la importación falla, todo vuelve a como estaba.
     */
    protected function vaciar(): void
    {
        ($this->informar)('Vaciando tablas de negocio');

        $tablas = $this->tablasAVaciar();

        if (DB::getDriverName() !== 'pgsql') {
            // Las pruebas corren en SQLite, que no tiene TRUNCATE.
            foreach ($tablas as $tabla) {
                DB::table($tabla)->delete();
            }

            return;
        }

        [$truncar, $borrar] = $this->repartirVaciado($tablas, $this->llavesForaneas());

        if ($truncar !== []) {
            DB::statement('TRUNCATE '.implode(', ', array_map(fn (string $tabla) => '"'.str_replace('"', '""', $tabla).'"', $truncar)));
        }

        foreach ($borrar as $tabla) {
            DB::table($tabla)->delete();
        }
    }

    /**
     * Separa las tablas a vaciar entre las que se pueden truncar juntas y las que hay que borrar con DELETE.
     * Una tabla no se puede truncar si otra que no se trunca la referencia; quitarla puede dejar sin poder truncarse a otra más: se repite hasta que no cambia.
     *
     * @param  array<int, string>  $tablas  en el orden en que se borrarían (las hijas primero)
     * @param  array<int, array{0: string, 1: string}>  $llaves  pares [tabla hija, tabla padre]
     * @return array{0: array<int, string>, 1: array<int, string>} [a truncar, a borrar con DELETE]
     */
    protected function repartirVaciado(array $tablas, array $llaves): array
    {
        $truncar = array_flip($tablas);

        do {
            $cambio = false;

            foreach ($llaves as [$hija, $padre]) {
                if (isset($truncar[$padre]) && ! isset($truncar[$hija])) {
                    unset($truncar[$padre]);
                    $cambio = true;
                }
            }
        } while ($cambio);

        return [
            array_values(array_filter($tablas, fn (string $tabla) => isset($truncar[$tabla]))),
            array_values(array_filter($tablas, fn (string $tabla) => ! isset($truncar[$tabla]))),
        ];
    }

    /** @return array<int, array{0: string, 1: string}> pares [tabla hija, tabla padre] de las llaves foráneas del esquema actual */
    protected function llavesForaneas(): array
    {
        $filas = DB::select("select c.relname as hija, p.relname as padre
            from pg_constraint k
            join pg_class c on c.oid = k.conrelid
            join pg_class p on p.oid = k.confrelid
            where k.contype = 'f' and c.relnamespace = (select oid from pg_namespace where nspname = current_schema())");

        return array_map(fn (object $fila) => [$fila->hija, $fila->padre], $filas);
    }

    /**
     * @param  array<int, array<string, mixed>>  $filas
     */
    protected function insertar(string $tabla, array $filas): void
    {
        foreach (array_chunk($filas, self::LOTE) as $lote) {
            DB::table($tabla)->insert($lote);
        }
    }

    /** Recuerda los ids de una tabla ya importada, para validar las llaves foráneas que apuntan a ella. */
    protected function registrarIds(string $tabla): void
    {
        $this->ids[$tabla] = DB::table($tabla)->pluck('id')->flip()->map(fn () => true)->all();
    }

    protected function texto(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        $valor = trim((string) $valor);

        // Algunos frontends anteriores guardaron el texto "null" en vez de dejar el campo vacío.
        if (in_array(Str::lower($valor), ['null', 'undefined'], true)) {
            $this->corregir('textos "null" o "undefined" literales convertidos a vacío');

            return null;
        }

        return $valor === '' ? null : $valor;
    }

    protected function booleano(mixed $valor, bool $porDefecto): bool
    {
        if ($valor === null) {
            return $porDefecto;
        }

        return in_array(Str::lower((string) $valor), ['1', 't', 'true'], true);
    }

    protected function fecha(mixed $valor): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $valor)->startOfDay();
    }

    protected function fechaOpcional(mixed $valor): ?CarbonImmutable
    {
        return $this->texto($valor) === null ? null : CarbonImmutable::parse((string) $valor);
    }

    /**
     * Devuelve el id si existe en la tabla destino; si no, null, y cuenta la referencia rota.
     */
    protected function llave(mixed $valor, string $tabla, string $etiqueta): ?int
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        $id = (int) $valor;

        if (! isset($this->ids[$tabla][$id])) {
            $this->corregir("{$etiqueta}: referencia inexistente anulada");

            return null;
        }

        return $id;
    }

    protected function usuarioPorEmail(mixed $email): ?int
    {
        $email = Str::lower(trim((string) $email));

        return $email === '' ? null : ($this->usuariosPorEmail[$email] ?? null);
    }

    /**
     * created_by / updated_by / deleted_by a partir del email guardado por el sistema anterior
     * (columnas `CreatorUserName`, `UpdaterUserName`, `DeleterUserName`).
     *
     * @return array<string, int|null>
     */
    protected function auditoria(object $fila): array
    {
        return [
            'created_by' => $this->usuarioPorEmail($fila->CreatorUserName ?? null),
            'updated_by' => $this->usuarioPorEmail($fila->UpdaterUserName ?? null),
            'deleted_by' => $this->usuarioPorEmail($fila->DeleterUserName ?? null),
        ];
    }

    /**
     * Nombre e IP de quien creó, editó y eliminó, tal como los guardó el sistema anterior.
     *
     * @return array<string, array<string, array<string, string|null>>>
     */
    protected function auditoriaVieja(object $fila): array
    {
        $auditoria = [];

        foreach (['Creator' => 'creado', 'Updater' => 'editado', 'Deleter' => 'eliminado'] as $prefijo => $clave) {
            $datos = array_filter([
                'usuario' => $this->texto($fila->{"{$prefijo}UserName"} ?? null),
                'nombre' => $this->texto($fila->{"{$prefijo}FullUserName"} ?? null),
                'ip' => $this->texto($fila->{"{$prefijo}IP"} ?? null),
            ]);

            if ($datos) {
                $auditoria[$clave] = $datos;
            }
        }

        return $auditoria ? ['auditoria' => $auditoria] : [];
    }

    /**
     * @return array<string, string|null>
     */
    protected function fechas(object $fila): array
    {
        return [
            'created_at' => $this->texto($fila->created_at ?? null),
            'updated_at' => $this->texto($fila->updated_at ?? null),
            'deleted_at' => $this->texto($fila->deleted_at ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    protected function json(array $datos): ?string
    {
        $datos = array_filter($datos, fn ($valor) => $valor !== null);

        return $datos ? json_encode($datos, JSON_UNESCAPED_UNICODE) : null;
    }

    protected function corregir(string $clave): void
    {
        $this->correcciones[$clave] = ($this->correcciones[$clave] ?? 0) + 1;
    }

    protected function contar(string $tabla, int $origen, int $importado): void
    {
        $this->conteos[$tabla] = ['origen' => $origen, 'importado' => $importado];
    }
}
