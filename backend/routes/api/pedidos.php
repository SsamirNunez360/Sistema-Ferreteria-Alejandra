<?php

use App\Http\Controllers\Api\Pedidos\PedidoController;
use Illuminate\Support\Facades\Route;

/*
| Módulo 3 · Pedidos en línea.
| Público (sin token): enviar un pedido (límite "pedidos") y consultarlo con número y teléfono (límite "consultas").
| Personal: consultar y cambiar estado (administrador y vendedor); papelera y restaurar (administrador).
*/

Route::post('/tienda/pedidos', [PedidoController::class, 'store'])->middleware('throttle:pedidos');
Route::get('/tienda/pedidos/consultar', [PedidoController::class, 'consultar'])->middleware('throttle:consultas');

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::middleware('rol:admin,vendedor')->group(function () {
        Route::get('/pedidos', [PedidoController::class, 'index']);
        Route::get('/pedidos/{id}', [PedidoController::class, 'show'])->whereNumber('id');
        Route::patch('/pedidos/{id}/estado', [PedidoController::class, 'estado'])->whereNumber('id');
        Route::delete('/pedidos/{id}', [PedidoController::class, 'destroy'])->whereNumber('id');
    });

    Route::middleware('rol:admin')->group(function () {
        Route::get('/pedidos/papelera', [PedidoController::class, 'papelera']);
        Route::post('/pedidos/{id}/restaurar', [PedidoController::class, 'restaurar'])->whereNumber('id');
    });
});
