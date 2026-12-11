<?php

use App\Services\Importador\ImportadorBase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

/**
 * Importador mínimo para probar la base: copia `Fruta` (origen) a `frutas` (destino).
 */
class ImportadorDePrueba extends ImportadorBase
{
    protected function tablasAVaciar(): array
    {
        return ['frutas'];
    }

    protected function tablasConId(): array
    {
        return ['frutas'];
    }

    protected function ejecutar(): void
    {
        ($this->informar)('Frutas');

        // Las referencias a la misma tabla se validan contra los ids del origen.
        $this->ids['frutas'] = $this->legado->table('Fruta')->pluck('id')->flip()->map(fn () => true)->all();

        $filas = $this->legado->table('Fruta')->orderBy('id')->get()->map(fn (object $f): array => [
            'id' => (int) $f->id,
            'nombre' => $this->texto($f->Fruta) ?? '',
            'activo' => $this->booleano($f->Activo, true),
            'fecha' => $this->fechaOpcional($f->Fecha)?->toDateString(),
            'padre_id' => $this->llave($f->Padre, 'frutas', 'frutas.padre_id'),
        ])->all();

        $this->insertar('frutas', $filas);
        $this->registrarIds('frutas');
        $this->contar('frutas', $this->legado->table('Fruta')->count(), count($filas));
    }
}

beforeEach(function () {
    config(['database.connections.legado' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    DB::purge('legado');

    Schema::create('frutas', function (Blueprint $table): void {
        $table->integer('id')->primary();
        $table->string('nombre');
        $table->boolean('activo');
        $table->date('fecha')->nullable();
        $table->integer('padre_id')->nullable();
    });

    Schema::connection('legado')->create('Fruta', function (Blueprint $table): void {
        $table->integer('id')->primary();
        foreach (['Fruta', 'Activo', 'Fecha', 'Padre'] as $columna) {
            $table->text($columna)->nullable();
        }
    });
    DB::connection('legado')->table('Fruta')->insert([
        ['id' => 1, 'Fruta' => ' PERA ', 'Activo' => 't', 'Fecha' => '2026-03-01', 'Padre' => null],
        ['id' => 2, 'Fruta' => 'null', 'Activo' => null, 'Fecha' => '', 'Padre' => '1'],
        ['id' => 3, 'Fruta' => 'UVA', 'Activo' => 'f', 'Fecha' => null, 'Padre' => '99'],
    ]);
});

it('importa, normaliza textos, booleanos y fechas, y anula referencias rotas', function () {
    $resultado = (new ImportadorDePrueba)->importar();

    expect($resultado['conteos']['frutas'])->toBe(['origen' => 3, 'importado' => 3]);

    $frutas = DB::table('frutas')->orderBy('id')->get();
    expect($frutas->pluck('nombre')->all())->toBe(['PERA', '', 'UVA'])
        ->and($frutas->pluck('activo')->map(fn ($v) => (bool) $v)->all())->toBe([true, true, false])
        ->and($frutas[0]->fecha)->toBe('2026-03-01')
        ->and($frutas[1]->fecha)->toBeNull()
        ->and($frutas[1]->padre_id)->toBe(1)
        ->and($frutas[2]->padre_id)->toBeNull();

    expect($resultado['correcciones'])->toMatchArray([
        'frutas.padre_id: referencia inexistente anulada' => 1,
        'textos "null" o "undefined" literales convertidos a vacío' => 1,
    ]);
});

it('se puede repetir sin duplicar', function () {
    $importador = new ImportadorDePrueba;
    $importador->importar();
    (new ImportadorDePrueba)->importar();

    expect(DB::table('frutas')->count())->toBe(3);
});

it('el origen no se modifica', function () {
    (new ImportadorDePrueba)->importar();

    expect(DB::connection('legado')->table('Fruta')->count())->toBe(3);
});
