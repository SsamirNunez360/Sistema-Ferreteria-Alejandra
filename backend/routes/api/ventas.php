<?php

use App\Http\Controllers\Api\Ventas\VentaController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'throttle:api', 'rol:admin,vendedor'])->group(function () {
    Route::get('/ventas', [VentaController::class, 'index']);
    Route::post('/ventas', [VentaController::class, 'store']);
    Route::get('/ventas/{venta}', [VentaController::class, 'show'])->whereNumber('venta');
});

Route::middleware(['auth:sanctum', 'throttle:api', 'rol:admin'])->group(function () {
    Route::get('/ventas/papelera', [VentaController::class, 'papelera']);
    Route::delete('/ventas/{venta}', [VentaController::class, 'destroy'])->whereNumber('venta');
    Route::post('/ventas/{id}/restaurar', [VentaController::class, 'restaurar'])->whereNumber('id');
});
