<?php

use App\Http\Controllers\Api\Inventario\CategoriaController;
use App\Http\Controllers\Api\Inventario\MovimientoController;
use App\Http\Controllers\Api\Inventario\ProductoController;
use Illuminate\Support\Facades\Route;

/*
| Módulo 1 · Productos e inventario.
| Consultar: administrador y vendedor. Crear, editar, eliminar, entradas y ajustes: solo administrador.
*/

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::middleware('rol:admin,vendedor')->group(function () {
        Route::get('/productos', [ProductoController::class, 'index']);
        Route::get('/productos/{id}', [ProductoController::class, 'show'])->whereNumber('id');
        Route::get('/categorias', [CategoriaController::class, 'index']);
        Route::get('/inventario/movimientos', [MovimientoController::class, 'index']);
    });

    Route::middleware('rol:admin')->group(function () {
        Route::get('/productos/papelera', [ProductoController::class, 'papelera']);
        Route::post('/productos/{id}/restaurar', [ProductoController::class, 'restaurar'])->whereNumber('id');
        Route::post('/productos', [ProductoController::class, 'store']);
        Route::put('/productos/{id}', [ProductoController::class, 'update'])->whereNumber('id');
        Route::delete('/productos/{id}', [ProductoController::class, 'destroy'])->whereNumber('id');

        Route::post('/inventario/movimientos', [MovimientoController::class, 'store']);

        Route::post('/categorias', [CategoriaController::class, 'store']);
        Route::put('/categorias/{id}', [CategoriaController::class, 'update'])->whereNumber('id');
        Route::delete('/categorias/{id}', [CategoriaController::class, 'destroy'])->whereNumber('id');
        Route::post('/categorias/{id}/restaurar', [CategoriaController::class, 'restaurar'])->whereNumber('id');
    });
});
