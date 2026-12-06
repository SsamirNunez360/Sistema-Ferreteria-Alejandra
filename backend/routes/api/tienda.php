<?php

use App\Http\Controllers\Api\Tienda\DisponibilidadController;
use Illuminate\Support\Facades\Route;

/*
| Tienda pública: existencia en tiempo real, sin token.
| Límite "tienda": 120 peticiones por minuto por IP (el sondeo usa 4 por minuto por pestaña).
*/

Route::middleware('throttle:tienda')->group(function () {
    Route::get('/productos/{id}/disponible', [DisponibilidadController::class, 'show'])->whereNumber('id');
    Route::get('/tienda/disponibilidad', [DisponibilidadController::class, 'index']);
});
