<?php

use App\Http\Controllers\Api\Cotizaciones\CotizacionController;
use Illuminate\Support\Facades\Route;

/*
| Módulo 2 · Cotizaciones.
| Cotizar, consultar, editar y anular: administrador y vendedor. Papelera y restaurar: administrador.
*/

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::middleware('rol:admin,vendedor')->group(function () {
        Route::get('/cotizaciones', [CotizacionController::class, 'index']);
        Route::post('/cotizaciones', [CotizacionController::class, 'store']);
        Route::get('/cotizaciones/{id}', [CotizacionController::class, 'show'])->whereNumber('id');
        Route::get('/cotizaciones/{id}/pdf', [CotizacionController::class, 'pdf'])->whereNumber('id');
        Route::put('/cotizaciones/{id}', [CotizacionController::class, 'update'])->whereNumber('id');
        Route::delete('/cotizaciones/{id}', [CotizacionController::class, 'destroy'])->whereNumber('id');
    });

    Route::middleware('rol:admin')->group(function () {
        Route::get('/cotizaciones/papelera', [CotizacionController::class, 'papelera']);
        Route::post('/cotizaciones/{id}/restaurar', [CotizacionController::class, 'restaurar'])->whereNumber('id');
    });
});
