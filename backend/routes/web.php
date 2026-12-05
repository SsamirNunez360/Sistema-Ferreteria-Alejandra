<?php

use App\Http\Controllers\Web\Auth\SesionController;
use App\Http\Controllers\Web\Panel\PanelController;
use Illuminate\Support\Facades\Route;

/*
 * Tienda en línea pública (Blade, renderizada en el servidor).
 */
Route::view('/', 'tienda.inicio')->name('inicio');

/*
 * Inicio y cierre de sesión del personal.
 */
Route::middleware('guest')->group(function () {
    Route::get('login', [SesionController::class, 'create'])->name('login');
    Route::post('login', [SesionController::class, 'store'])->middleware('throttle:login')->name('login.store');
});
Route::post('logout', [SesionController::class, 'destroy'])->middleware('auth')->name('logout');

/*
 * Panel administrativo: solo usuarios autenticados.
 */
Route::middleware('auth')->prefix('panel')->name('panel.')->group(function () {
    Route::get('/', PanelController::class)->name('inicio');
});
