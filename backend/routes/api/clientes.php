<?php

use App\Http\Controllers\Api\Clientes\ClienteController;
use Illuminate\Support\Facades\Route;

/*
| Módulo 4 · Clientes y crédito.
| Registrar, editar, consultar y abonar: administrador y vendedor (el límite de crédito solo lo cambia el administrador).
| Eliminar, papelera y restaurar: administrador.
*/

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::middleware('rol:admin,vendedor')->group(function () {
        Route::get('/clientes', [ClienteController::class, 'index']);
        Route::post('/clientes', [ClienteController::class, 'store']);
        Route::get('/clientes/{id}', [ClienteController::class, 'show'])->whereNumber('id');
        Route::put('/clientes/{id}', [ClienteController::class, 'update'])->whereNumber('id');
        Route::patch('/clientes/{id}', [ClienteController::class, 'update'])->whereNumber('id');
        Route::post('/clientes/{id}/abonos', [ClienteController::class, 'abonar'])->whereNumber('id');
    });

    Route::middleware('rol:admin')->group(function () {
        Route::delete('/clientes/{id}', [ClienteController::class, 'destroy'])->whereNumber('id');
        Route::get('/clientes/papelera', [ClienteController::class, 'papelera']);
        Route::post('/clientes/{id}/restaurar', [ClienteController::class, 'restaurar'])->whereNumber('id');
    });
});
