<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

/*
| Autenticación con Sanctum (tokens Bearer).
| Las rutas de cada módulo están en routes/api/<modulo>.php.
*/

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
});

require __DIR__.'/api/nucleo.php';
require __DIR__.'/api/inventario.php';
require __DIR__.'/api/cotizaciones.php';
require __DIR__.'/api/pedidos.php';
require __DIR__.'/api/clientes.php';
require __DIR__.'/api/ventas.php';
require __DIR__.'/api/caja.php';
require __DIR__.'/api/tienda.php';
