<?php

use App\Http\Controllers\Api\Nucleo\BitacoraController;
use App\Http\Controllers\Api\Nucleo\PapeleraController;
use App\Http\Controllers\Api\Nucleo\RolController;
use App\Http\Controllers\Api\Nucleo\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
| Núcleo: usuarios, roles, bitácora y papelera. Solo el administrador.
*/

Route::middleware(['auth:sanctum', 'throttle:api', 'rol:admin'])->group(function () {
    Route::get('/roles', [RolController::class, 'index']);

    Route::get('/usuarios', [UsuarioController::class, 'index']);
    Route::post('/usuarios', [UsuarioController::class, 'store']);
    Route::get('/usuarios/{id}', [UsuarioController::class, 'show'])->whereNumber('id');
    Route::put('/usuarios/{id}', [UsuarioController::class, 'update'])->whereNumber('id');
    Route::delete('/usuarios/{id}', [UsuarioController::class, 'destroy'])->whereNumber('id');

    Route::get('/bitacora', [BitacoraController::class, 'index']);
    Route::get('/bitacora/{id}', [BitacoraController::class, 'show'])->whereNumber('id');

    Route::get('/papelera', [PapeleraController::class, 'resumen']);
    Route::get('/papelera/{tipo}', [PapeleraController::class, 'index'])->where('tipo', '[a-z_]+');
    Route::post('/papelera/{tipo}/{id}/restaurar', [PapeleraController::class, 'restaurar'])
        ->where('tipo', '[a-z_]+')->whereNumber('id');
});
