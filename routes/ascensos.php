<?php

use App\Http\Controllers\Api\V1\Ascensos\ConvocatoriaController;
use App\Http\Controllers\Api\V1\Ascensos\EscalafonController;
use App\Http\Controllers\Api\V1\Ascensos\PersonaAscensoController;
use App\Http\Controllers\Api\V1\Ascensos\ProyeccionAscensoController;
use App\Http\Controllers\Api\V1\Ascensos\ReglamentoController;
use App\Http\Controllers\Api\V1\Ascensos\RequisitoReglamentoController;
use Illuminate\Support\Facades\Route;

// Buscador del personal (para elegir a quién proyectar)
Route::get('personas-ascenso', [PersonaAscensoController::class, 'index'])->name('personas-ascenso.index');

// Proyección de ascensos por gestión
Route::get('proyecciones/gestiones', [ProyeccionAscensoController::class, 'gestiones'])->name('proyecciones.gestiones');
Route::apiResource('proyecciones', ProyeccionAscensoController::class)->parameters(['proyecciones' => 'proyeccion'])->withTrashed(['show']);
Route::patch('proyecciones/{proyeccion}/restore', [ProyeccionAscensoController::class, 'restore'])->withTrashed()->name('proyecciones.restore');

// Convocatoria: resultados del proceso de cada gestión
Route::get('convocatoria', [ConvocatoriaController::class, 'index'])->name('convocatoria.index');
Route::get('convocatoria/grados', [ConvocatoriaController::class, 'grados'])->name('convocatoria.grados');
Route::post('convocatoria/procesar', [ConvocatoriaController::class, 'procesar'])->name('convocatoria.procesar');
Route::put('convocatoria/{resultado}', [ConvocatoriaController::class, 'resolver'])->whereNumber('resultado')->name('convocatoria.resolver');

// Consulta de los reglamentos de ascenso (solo lectura)
Route::get('reglamentos', [ReglamentoController::class, 'index'])->name('reglamentos.index');
Route::get('reglamentos/{reglamento}/estructura', [ReglamentoController::class, 'estructura'])->name('reglamentos.estructura');
Route::get('reglamentos/{reglamento}/secciones/{seccion}', [ReglamentoController::class, 'seccion'])->whereNumber('seccion')->name('reglamentos.secciones.show');
Route::get('reglamentos/{reglamento}/secciones/{seccion}/contenido', [ReglamentoController::class, 'contenido'])->whereNumber('seccion')->name('reglamentos.secciones.contenido');
Route::get('reglamentos/{reglamento}/buscar', [ReglamentoController::class, 'buscar'])->name('reglamentos.buscar');
Route::get('reglamentos/{reglamento}/requisitos', [RequisitoReglamentoController::class, 'index'])->name('reglamentos.requisitos');
Route::get('reglamentos/{reglamento}/tiempos-servicio', [RequisitoReglamentoController::class, 'tiempos'])->name('reglamentos.tiempos');
Route::get('reglamentos/{reglamento}/requisitos-por-grado', [RequisitoReglamentoController::class, 'porGrado'])->name('reglamentos.requisitos-por-grado');

// Catálogo de escalafones y grados (ids de la API de personal)
Route::get('escalafones', [EscalafonController::class, 'index'])->name('escalafones.index');
