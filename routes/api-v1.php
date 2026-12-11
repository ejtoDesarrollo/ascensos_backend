<?php

use App\Http\Controllers\Api\V1\Administrator\MenuItem\MenuItemController;
use App\Http\Controllers\Api\V1\Administrator\Permission\PermissionController;
use App\Http\Controllers\Api\V1\Administrator\Role\RoleController;
use App\Http\Controllers\Api\V1\Administrator\User\UserController;
use App\Http\Controllers\Api\V1\Archivo\ArchivoController;
use App\Http\Controllers\Api\V1\Auth\ActivacionMilitarController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\PerfilController;
use App\Http\Controllers\Api\V1\Auth\RecuperacionContrasenaController;
use App\Http\Controllers\Api\V1\Auth\SocialAuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('token', [AuthController::class, 'token'])->name('auth.token');
    Route::post('refresh', [AuthController::class, 'refresh'])->name('auth.refresh');
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:api')->name('auth.logout');
    Route::get('me', [AuthController::class, 'me'])->middleware('auth:api')->name('auth.me');
    Route::get('menu', [AuthController::class, 'menu'])->middleware('auth:api')->name('auth.menu');
    Route::put('preferencias', [AuthController::class, 'preferencias'])->middleware('auth:api')->name('auth.preferencias');
    Route::put('perfil', [PerfilController::class, 'actualizar'])->middleware('auth:api')->name('auth.perfil');
    Route::put('contrasena', [PerfilController::class, 'cambiarContrasena'])->middleware(['auth:api', 'throttle:6,1'])->name('auth.contrasena');
    Route::post('olvide-contrasena', [RecuperacionContrasenaController::class, 'solicitar'])->middleware('throttle:5,1')->name('auth.olvide');
    Route::post('restablecer-contrasena', [RecuperacionContrasenaController::class, 'restablecer'])->middleware('throttle:6,1')->name('auth.restablecer');
    Route::post('militar/codigo', [ActivacionMilitarController::class, 'solicitarCodigo'])->middleware('throttle:3,1')->name('auth.militar.codigo');
    Route::post('militar/activar', [ActivacionMilitarController::class, 'activar'])->middleware('throttle:6,1')->name('auth.militar.activar');

    Route::prefix('social')->group(function (): void {
        Route::post('google', [SocialAuthController::class, 'google'])->name('auth.social.google');
        Route::post('microsoft', [SocialAuthController::class, 'microsoft'])->name('auth.social.microsoft');
        Route::post('agetic', [SocialAuthController::class, 'agetic'])->name('auth.social.agetic');
    });
});

Route::middleware('auth:api')->group(function (): void {
    Route::apiResource('menu-items', MenuItemController::class);
    Route::apiResource('roles', RoleController::class);
    Route::apiResource('permissions', PermissionController::class);

    Route::apiResource('users', UserController::class)->withTrashed(['show']);
    Route::patch('users/{user}/restore', [UserController::class, 'restore'])->withTrashed()->name('users.restore');

    Route::post('archivos', [ArchivoController::class, 'store'])->name('archivos.store');
    Route::get('archivos/{archivo}', [ArchivoController::class, 'show'])->whereUuid('archivo')->name('archivos.show');

    // Catálogos de config/catalogos.php (vacío hasta que el sistema registre los suyos).
    Route::group([], base_path('routes/catalogos.php'));

    // Deudas: controles, verificaciones y consulta.
    Route::group([], base_path('routes/deudas.php'));

    // Proceso de ascensos: proyección y convocatoria.
    Route::group([], base_path('routes/ascensos.php'));
});
