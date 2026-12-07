<?php

use App\Http\Controllers\Web\Auth\SesionController;
use App\Http\Controllers\Web\Panel\CategoriaController;
use App\Http\Controllers\Web\Panel\CotizacionController;
use App\Http\Controllers\Web\Panel\InventarioController;
use App\Http\Controllers\Web\Panel\PanelController;
use App\Http\Controllers\Web\Panel\ProductoController;
use App\Http\Controllers\Web\Tienda\TiendaController;
use Illuminate\Support\Facades\Route;

/*
 * Tienda en línea pública (Blade, renderizada en el servidor).
 */
Route::get('/', [TiendaController::class, 'inicio'])->name('inicio');
Route::get('productos', [TiendaController::class, 'catalogo'])->name('tienda.catalogo');
Route::get('productos/{slug}', [TiendaController::class, 'producto'])->name('tienda.producto');
Route::get('creditos', [TiendaController::class, 'creditos'])->name('tienda.creditos');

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

    // Módulo 1 · Productos e inventario. Solo administración: crear, editar, eliminar, entradas y ajustes.
    Route::middleware('rol:admin')->group(function () {
        Route::get('productos/papelera', [ProductoController::class, 'papelera'])->name('productos.papelera');
        Route::post('productos/{id}/restaurar', [ProductoController::class, 'restaurar'])
            ->whereNumber('id')->name('productos.restaurar');
        Route::resource('productos', ProductoController::class)
            ->except(['index', 'show'])->parameters(['productos' => 'producto']);

        Route::get('inventario/nuevo', [InventarioController::class, 'create'])->name('inventario.create');
        Route::post('inventario', [InventarioController::class, 'store'])->name('inventario.store');

        Route::get('categorias/papelera', [CategoriaController::class, 'papelera'])->name('categorias.papelera');
        Route::post('categorias/{id}/restaurar', [CategoriaController::class, 'restaurar'])
            ->whereNumber('id')->name('categorias.restaurar');
        Route::resource('categorias', CategoriaController::class)
            ->only(['index', 'store', 'update', 'destroy'])->parameters(['categorias' => 'categoria']);
    });

    // Consulta de productos y kárdex: administración y vendedores.
    Route::middleware('rol:admin,vendedor')->group(function () {
        Route::get('productos', [ProductoController::class, 'index'])->name('productos.index');
        Route::get('productos/{producto}', [ProductoController::class, 'show'])->whereNumber('producto')->name('productos.show');
        Route::get('inventario', [InventarioController::class, 'index'])->name('inventario.index');

        // Módulo 2 · Cotizaciones: administración y vendedores cotizan, imprimen y anulan.
        Route::get('cotizaciones/{cotizacion}/imprimir', [CotizacionController::class, 'imprimir'])
            ->whereNumber('cotizacion')->name('cotizaciones.imprimir');
        Route::get('cotizaciones/{cotizacion}/pdf', [CotizacionController::class, 'pdf'])
            ->whereNumber('cotizacion')->name('cotizaciones.pdf');
        Route::resource('cotizaciones', CotizacionController::class)
            ->parameters(['cotizaciones' => 'cotizacion'])->where(['cotizacion' => '[0-9]+']);
    });

    // Papelera de cotizaciones (anuladas): solo administración.
    Route::middleware('rol:admin')->group(function () {
        Route::get('cotizaciones/papelera', [CotizacionController::class, 'papelera'])->name('cotizaciones.papelera');
        Route::post('cotizaciones/{id}/restaurar', [CotizacionController::class, 'restaurar'])
            ->whereNumber('id')->name('cotizaciones.restaurar');
    });
});
