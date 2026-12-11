<?php

use App\Http\Controllers\Api\V1\Deudas\ConsultarDeudasController;
use App\Http\Controllers\Api\V1\Deudas\ControlDeudaController;
use App\Http\Controllers\Api\V1\Deudas\VerificarDeudaController;
use Illuminate\Support\Facades\Route;

// Controles de deuda (catálogo)
Route::apiResource('control-deudas', ControlDeudaController::class)->parameters(['control-deudas' => 'control_deuda'])->withTrashed(['show']);
Route::patch('control-deudas/{control_deuda}/restore', [ControlDeudaController::class, 'restore'])->withTrashed()->name('control-deudas.restore');
Route::put('control-deudas/{control_deuda}/usuarios', [ControlDeudaController::class, 'usuarios'])->name('control-deudas.usuarios');

// Verificación de deudas por persona y gestión
Route::get('verificar-deudas/eliminadas', [VerificarDeudaController::class, 'eliminadas'])->name('verificar-deudas.eliminadas');
Route::apiResource('verificar-deudas', VerificarDeudaController::class)->parameters(['verificar-deudas' => 'verificar_deuda'])
    ->only(['index', 'store', 'show', 'destroy'])->withTrashed(['show']);
Route::patch('verificar-deudas/{verificar_deuda}/restore', [VerificarDeudaController::class, 'restore'])->withTrashed()->name('verificar-deudas.restore');
Route::get('verificar-deudas/{verificar_deuda}/documento', [VerificarDeudaController::class, 'documento'])->name('verificar-deudas.documento');

// Consulta de deudas (militar: solo la propia)
Route::get('consultar-deudas', [ConsultarDeudasController::class, 'index'])->name('consultar-deudas.index');
