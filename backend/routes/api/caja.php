<?php

use App\Http\Controllers\Api\Caja\CorteCajaController;
use Illuminate\Support\Facades\Route;

Route::prefix('cortes-caja')->middleware(['auth:sanctum', 'throttle:api', 'rol:admin,vendedor'])->group(function () {
    Route::get('/', [CorteCajaController::class, 'index']);
    Route::get('/resumen', [CorteCajaController::class, 'resumen']);
    Route::post('/', [CorteCajaController::class, 'store']);
    Route::get('/{id}', [CorteCajaController::class, 'show'])->whereNumber('id');
});
