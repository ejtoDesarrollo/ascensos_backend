<?php

use App\Models\Reglamento;
use App\Models\ReglamentoDocumento;
use App\Models\RequisitoReglamento;
use App\Models\TiempoServicio;
use App\Services\CargadorDeReglas;
use Database\Seeders\RequisitosAscenso2025Seeder;
use Database\Seeders\RequisitosBasicos2025Seeder;
use Database\Seeders\RequisitosOficialesGenerales2025Seeder;
use Database\Seeders\TiemposServicio2025Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->reglamento = Reglamento::create(['regl_anio' => 2025, 'regl_codigoreglto' => 'R-EB-DB-0005', 'regl_nombre' => 'Prueba', 'origen' => 'texto']);

    foreach ([['24', 35], ['25', 38], ['26', 41]] as $orden => [$numero, $pagina]) {
        $this->reglamento->secciones()->create(['tipo' => 'articulo', 'numero' => $numero, 'titulo' => "ART {$numero}", 'pagina_inicio' => $pagina, 'pagina_fin' => $pagina + 2, 'orden' => $orden + 1]);
    }

    $this->seed([TiemposServicio2025Seeder::class, RequisitosBasicos2025Seeder::class, RequisitosAscenso2025Seeder::class, RequisitosOficialesGenerales2025Seeder::class]);
    $this->reglas = app(CargadorDeReglas::class);
});

function rutaTemporal(): string
{
    return sys_get_temp_dir().'/reglas_'.uniqid().'.json';
}

it('exporta las reglas a un documento con requisitos, tiempos y el artículo por número y página', function () {
    $documento = $this->reglas->exportar($this->reglamento);

    expect($documento['esquema_version'])->toBe(1)
        ->and($documento['reglamento'])->toBe(['anio' => 2025, 'codigo' => 'R-EB-DB-0005'])
        ->and($documento['tiempos_servicio'])->toHaveCount(47)
        ->and($documento['requisitos'])->toHaveCount(60);

    $medico = collect($documento['requisitos'])->firstWhere('clave', 'CERT_MEDICO');
    expect($medico['articulo'])->toBe(['numero' => '24', 'pagina' => 35])
        ->and($medico['vigencia_dias'])->toBe(30)
        ->and($medico['estado'])->toBe('sin_verificar');
});

it('cargar el documento exportado deja exactamente las mismas reglas', function () {
    $antes = $this->reglas->exportar($this->reglamento);

    $resultado = $this->reglas->cargar($antes);

    expect($resultado)->toMatchArray(['requisitos' => 60, 'tiempos' => 47, 'sin_articulo' => 0])
        ->and($this->reglas->exportar($this->reglamento->fresh()))->toBe($antes)
        ->and(RequisitoReglamento::count())->toBe(60)
        ->and(TiempoServicio::count())->toBe(47);
});

it('guarda el documento completo con su versión de esquema y lo reemplaza al cargar de nuevo', function () {
    $documento = $this->reglas->exportar($this->reglamento);

    $this->reglas->cargar($documento);
    $documento['requisitos'][0]['estado'] = 'verificado';
    $documento['requisitos'][0]['campo_nuevo_de_otra_version'] = ['uno' => 1];
    $this->reglas->cargar($documento);

    $guardado = ReglamentoDocumento::sole();
    expect($guardado->esquema_version)->toBe(1)
        ->and($guardado->hash)->toHaveLength(64)
        ->and($guardado->contenido['requisitos'][0]['estado'])->toBe('verificado')
        ->and($guardado->contenido['requisitos'][0]['campo_nuevo_de_otra_version'])->toBe(['uno' => 1])
        ->and(RequisitoReglamento::count())->toBe(60);
});

it('rechaza un documento con errores y no toca nada', function () {
    $documento = $this->reglas->exportar($this->reglamento);
    $documento['requisitos'][0]['tipo'] = 'inventado';
    $documento['requisitos'][1]['clave'] = $documento['requisitos'][2]['clave'];
    unset($documento['requisitos'][3]['descripcion']);

    expect(fn () => $this->reglas->cargar($documento))->toThrow(InvalidArgumentException::class, 'no es válido')
        ->and(RequisitoReglamento::count())->toBe(60)
        ->and(ReglamentoDocumento::count())->toBe(0);

    expect(fn () => $this->reglas->cargar(['esquema_version' => 99] + $documento))->toThrow(InvalidArgumentException::class, 'no está soportada');
});

it('rechaza las reglas de un reglamento que no está cargado', function () {
    $documento = $this->reglas->exportar($this->reglamento);
    $documento['reglamento']['anio'] = 2031;

    expect(fn () => $this->reglas->cargar($documento))->toThrow(InvalidArgumentException::class, 'No existe el reglamento del año 2031');
});

it('avisa de los requisitos cuyo artículo no está en el texto cargado', function () {
    $documento = $this->reglas->exportar($this->reglamento);
    $documento['requisitos'][0]['articulo'] = ['numero' => '999', 'pagina' => 1];

    expect($this->reglas->cargar($documento)['sin_articulo'])->toBe(1)
        ->and(RequisitoReglamento::where('clave', $documento['requisitos'][0]['clave'])->sole()->seccion_id)->toBeNull();
});

it('los comandos exportan y cargan el JSON, validan y avisan de los errores', function () {
    $archivo = rutaTemporal();

    $this->artisan('reglamentos:exportar-reglas', ['anio' => 2025, 'archivo' => $archivo])->expectsOutputToContain('60 requisitos y 47 tiempos')->assertSuccessful();
    expect(json_decode(file_get_contents($archivo), true)['requisitos'])->toHaveCount(60);

    $this->artisan('reglamentos:cargar-reglas', ['archivo' => $archivo, '--validar' => true])->expectsOutputToContain('El documento es válido')->assertSuccessful();
    expect(ReglamentoDocumento::count())->toBe(0);

    $this->artisan('reglamentos:cargar-reglas', ['archivo' => $archivo])->expectsOutputToContain('60 requisitos y 47 tiempos de servicio cargados')->assertSuccessful();
    expect(ReglamentoDocumento::count())->toBe(1);

    // Con el documento guardado, exportar entrega ese documento y no lo reconstruye desde las tablas.
    $guardado = ReglamentoDocumento::sole();
    $contenido = $guardado->contenido;
    $contenido['requisitos'][0]['estado'] = 'verificado';
    $guardado->update(['contenido' => $contenido]);

    $this->artisan('reglamentos:exportar-reglas', ['anio' => 2025, 'archivo' => $archivo])->expectsOutputToContain('documento guardado')->assertSuccessful();
    expect(json_decode(file_get_contents($archivo), true)['requisitos'][0]['estado'])->toBe('verificado');

    file_put_contents($archivo, '{ no es json');
    $this->artisan('reglamentos:cargar-reglas', ['archivo' => $archivo])->expectsOutputToContain('no es un JSON válido')->assertFailed();
    $this->artisan('reglamentos:cargar-reglas', ['archivo' => '/no/existe.json'])->expectsOutputToContain('No existe el archivo')->assertFailed();
    $this->artisan('reglamentos:exportar-reglas', ['anio' => 2031])->expectsOutputToContain('No existe un reglamento')->assertFailed();
});
