<?php

use App\Http\Controllers\Api\V1\Catalogo\CatalogoController;
use Illuminate\Support\Facades\Route;

/*
| Rutas de los catálogos registrados en config/catalogos.php. Mismo controlador para todos: el catálogo se indica
| en el parámetro por defecto `catalogo`. Se carga dentro del grupo autenticado de routes/api-v1.php.
*/
foreach (array_keys(config('catalogos')) as $catalogo) {
    Route::prefix($catalogo)->name("{$catalogo}.")->controller(CatalogoController::class)->group(function () use ($catalogo): void {
        Route::get('/', 'index')->defaults('catalogo', $catalogo)->name('index');
        Route::post('/', 'store')->defaults('catalogo', $catalogo)->name('store');
        Route::get('{id}', 'show')->whereNumber('id')->defaults('catalogo', $catalogo)->name('show');
        Route::match(['put', 'patch'], '{id}', 'update')->whereNumber('id')->defaults('catalogo', $catalogo)->name('update');
        Route::delete('{id}', 'destroy')->whereNumber('id')->defaults('catalogo', $catalogo)->name('destroy');
    });
}
