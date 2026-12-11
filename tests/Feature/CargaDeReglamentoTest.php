<?php

use App\Models\Reglamento;
use App\Models\ReglamentoSeccion;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function carpetaDeReglamento(): string
{
    $carpeta = sys_get_temp_dir().'/reglamento_'.uniqid();
    mkdir($carpeta);

    file_put_contents($carpeta.'/00-indice.md', "# Índice\n");
    file_put_contents($carpeta.'/01-portada.md', "# Portada\n\n---\n**[Página 1 del PDF]**\n\nARTÍCULO 24.- (REQUISITOS BÁSICOS) ........ 16 - 110\n");
    file_put_contents($carpeta.'/02-cuerpo.md', <<<'MD'
# Cuerpo

---
**[Página 2 del PDF]**

RESERVADO LIBRO I GENERALIDADES
TÍTULO I
DISPOSICIONES
CAPÍTULO ÚNICO
OBJETO Y FINALIDAD
### ARTÍCULO 1.- (OBJETO)

Reglamentar el proceso de ascenso.
RESERVADO 2 - 110

---
**[Página 3 del PDF]**

ARTÍCULO 2.- (FINALIDAD). Garantizar la aplicación.
Según el artículo 5 de la Ley, se aplicará.
CAPÍTULO II
BASES
Artículo 3.
Texto del tercero.

---
**[Página 4 del PDF]** (sin texto reconocido)

---
**[Página 5 del PDF]**

ANEXO “A” (Tribunal) AL REGLAMENTO
ARTÍCULO 1.- (OBJETO).
Texto del anexo.
ANEXO “A” (Tribunal) AL REGLAMENTO
Más texto.
MD);

    return $carpeta;
}

it('carga el texto por página y arma el árbol de secciones', function () {
    $this->artisan('reglamentos:cargar-texto', [
        'carpeta' => carpetaDeReglamento(), '--anio' => 2025, '--codigo' => 'R-EB-DB-0005', '--nombre' => 'Reglamento de prueba', '--indice' => '1',
    ])->assertSuccessful();

    $reglamento = Reglamento::firstWhere('regl_anio', 2025);

    expect($reglamento->hash_fuente)->toHaveLength(64)
        ->and($reglamento->paginas)->toHaveCount(5)
        ->and($reglamento->paginas->firstWhere('pagina', 4)->texto)->toBe('');

    $porTipo = $reglamento->secciones->groupBy('tipo')->map->count()->all();
    expect($porTipo)->toBe(['libro' => 1, 'titulo' => 1, 'capitulo' => 2, 'articulo' => 4, 'anexo' => 1]);

    $articulo1 = $reglamento->secciones->first(fn (ReglamentoSeccion $s) => $s->tipo === 'articulo' && $s->numero === '1' && $s->padre->tipo === 'capitulo');
    expect($articulo1->titulo)->toBe('OBJETO')
        ->and($articulo1->texto)->toBe('Reglamentar el proceso de ascenso.')
        ->and($articulo1->padre->numero)->toBe('ÚNICO')
        ->and($articulo1->padre->padre->tipo)->toBe('titulo');
});

it('no confunde una referencia a un artículo con un encabezado y respeta el texto', function () {
    $this->artisan('reglamentos:cargar-texto', [
        'carpeta' => carpetaDeReglamento(), '--anio' => 2025, '--codigo' => 'R-EB-DB-0005', '--nombre' => 'X', '--indice' => '1',
    ])->assertSuccessful();

    $articulo2 = ReglamentoSeccion::where('tipo', 'articulo')->where('numero', '2')->first();
    expect($articulo2->texto)->toContain('Garantizar la aplicación.')->toContain('Según el artículo 5 de la Ley')
        ->and(ReglamentoSeccion::where('tipo', 'articulo')->where('numero', '5')->exists())->toBeFalse();

    $articulo3 = ReglamentoSeccion::where('tipo', 'articulo')->where('numero', '3')->first();
    expect($articulo3->padre->numero)->toBe('II')
        ->and($articulo3->texto)->toBe('Texto del tercero.');
});

it('deja los artículos de un anexo dentro del anexo y no repite el anexo en cada página', function () {
    $this->artisan('reglamentos:cargar-texto', [
        'carpeta' => carpetaDeReglamento(), '--anio' => 2025, '--codigo' => 'R-EB-DB-0005', '--nombre' => 'X', '--indice' => '1',
    ])->assertSuccessful();

    $anexo = ReglamentoSeccion::where('tipo', 'anexo')->sole();
    expect($anexo->numero)->toBe('A')
        ->and($anexo->hijas)->toHaveCount(1)
        ->and($anexo->hijas->first()->texto)->toContain('Texto del anexo.')->toContain('Más texto.');
});

it('no genera secciones con las páginas de índice', function () {
    $this->artisan('reglamentos:cargar-texto', [
        'carpeta' => carpetaDeReglamento(), '--anio' => 2025, '--codigo' => 'R-EB-DB-0005', '--nombre' => 'X', '--indice' => '1',
    ])->assertSuccessful();

    expect(ReglamentoSeccion::where('tipo', 'articulo')->where('numero', '24')->exists())->toBeFalse();
});

it('al cargar de nuevo reemplaza el texto del mismo año sin duplicar', function () {
    $argumentos = ['carpeta' => carpetaDeReglamento(), '--anio' => 2025, '--codigo' => 'R-EB-DB-0005', '--nombre' => 'X', '--indice' => '1'];

    $this->artisan('reglamentos:cargar-texto', $argumentos)->assertSuccessful();
    $this->artisan('reglamentos:cargar-texto', $argumentos)->assertSuccessful();

    expect(Reglamento::count())->toBe(1)
        ->and(Reglamento::first()->paginas)->toHaveCount(5)
        ->and(ReglamentoSeccion::where('tipo', 'capitulo')->count())->toBe(2);
});

it('falla con un mensaje claro si faltan datos o archivos', function () {
    $this->artisan('reglamentos:cargar-texto', ['carpeta' => '/no/existe', '--anio' => 2025, '--codigo' => 'A', '--nombre' => 'B'])
        ->expectsOutputToContain('No hay archivos .md')
        ->assertFailed();

    $this->artisan('reglamentos:cargar-texto', ['carpeta' => carpetaDeReglamento()])
        ->expectsOutputToContain('Falta la opción --anio')
        ->assertFailed();
});
