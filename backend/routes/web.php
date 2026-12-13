<?php

use App\Http\Controllers\Web\Auth\SesionController;
use App\Http\Controllers\Web\Panel\CategoriaController;
use App\Http\Controllers\Web\Panel\ClienteController;
use App\Http\Controllers\Web\Panel\CorteCajaController;
use App\Http\Controllers\Web\Panel\CotizacionController;
use App\Http\Controllers\Web\Panel\InventarioController;
use App\Http\Controllers\Web\Panel\PanelController;
use App\Http\Controllers\Web\Panel\PedidoController;
use App\Http\Controllers\Web\Panel\ProductoController;
use App\Http\Controllers\Web\Panel\UsuarioController;
use App\Http\Controllers\Web\Panel\VentaController;
use App\Http\Controllers\Web\Tienda\CarritoController;
use App\Http\Controllers\Web\Tienda\IndexacionController;
use App\Http\Controllers\Web\Tienda\PedidoController as TiendaPedidoController;
use App\Http\Controllers\Web\Tienda\TiendaController;
use Illuminate\Support\Facades\Route;

/*
 * Tienda en línea pública (Blade, renderizada en el servidor).
 */
Route::get('/', [TiendaController::class, 'inicio'])->name('inicio');
Route::get('productos', [TiendaController::class, 'catalogo'])->name('tienda.catalogo');
Route::get('productos/{slug}', [TiendaController::class, 'producto'])->name('tienda.producto');
Route::get('creditos', [TiendaController::class, 'creditos'])->name('tienda.creditos');
Route::get('robots.txt', [IndexacionController::class, 'robots'])->name('tienda.robots');
Route::get('sitemap.xml', [IndexacionController::class, 'sitemap'])->name('tienda.sitemap');

// Pedido en línea: carrito en la sesión, envío (aparta existencia) y consulta con número y teléfono.
Route::get('mi-pedido', [CarritoController::class, 'index'])->name('tienda.carrito');
Route::post('mi-pedido', [CarritoController::class, 'store'])->name('tienda.carrito.agregar');
Route::patch('mi-pedido/{producto}', [CarritoController::class, 'update'])->whereNumber('producto')->name('tienda.carrito.cambiar');
Route::delete('mi-pedido/{producto}', [CarritoController::class, 'destroy'])->whereNumber('producto')->name('tienda.carrito.quitar');
Route::post('pedidos', [TiendaPedidoController::class, 'store'])->middleware('throttle:pedidos')->name('tienda.pedido.enviar');
Route::get('pedido-recibido', [TiendaPedidoController::class, 'recibido'])->name('tienda.pedido.recibido');
Route::get('consultar-pedido', [TiendaPedidoController::class, 'consultar'])->middleware('throttle:consultas')->name('tienda.consultar');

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

    Route::resource('usuarios', UsuarioController::class)->only(['index', 'create', 'store', 'edit', 'update'])
        ->parameters(['usuarios' => 'usuario'])->where(['usuario' => '[0-9]+'])
        ->middleware('can:administrar-personal');

    // Módulo 1 · Productos e inventario. Solo administración: crear, editar, eliminar, entradas y ajustes.
    Route::middleware('rol:admin')->group(function () {
        Route::get('productos/papelera', [ProductoController::class, 'papelera'])->name('productos.papelera');
        Route::get('productos/siguiente-codigo/{categoria}', [ProductoController::class, 'siguienteCodigo'])
            ->whereNumber('categoria')->name('productos.siguiente-codigo');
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

        // Módulo 3 · Pedidos en línea: confirmar, marcar listos, cancelar y enviar a la papelera.
        Route::patch('pedidos/{pedido}/estado', [PedidoController::class, 'estado'])->whereNumber('pedido')->name('pedidos.estado');
        Route::resource('pedidos', PedidoController::class)->only(['index', 'show', 'destroy'])->where(['pedido' => '[0-9]+']);

        Route::get('ventas/{venta}/imprimir', [VentaController::class, 'imprimir'])
            ->whereNumber('venta')->name('ventas.imprimir');
        Route::get('ventas/{venta}/pdf', [VentaController::class, 'pdf'])
            ->whereNumber('venta')->name('ventas.pdf');
        Route::resource('ventas', VentaController::class)->only(['index', 'create', 'store', 'show'])
            ->parameters(['ventas' => 'venta'])->where(['venta' => '[0-9]+']);

        Route::get('cortes-caja', [CorteCajaController::class, 'index'])->name('cortes-caja.index');
        Route::post('cortes-caja', [CorteCajaController::class, 'store'])->name('cortes-caja.store');
        Route::get('cortes-caja/{id}', [CorteCajaController::class, 'show'])->whereNumber('id')->name('cortes-caja.show');

        // Módulo 4 · Clientes y crédito: registrar, editar, ver estado de cuenta y recibir abonos.
        Route::post('clientes/{cliente}/abonos', [ClienteController::class, 'abonar'])->whereNumber('cliente')->name('clientes.abonar');
        Route::get('clientes/{cliente}/estado-de-cuenta', [ClienteController::class, 'estadoCuenta'])->whereNumber('cliente')->name('clientes.estado-cuenta');
        Route::resource('clientes', ClienteController::class)->except(['destroy'])->where(['cliente' => '[0-9]+']);
    });

    // Anulación y papelera: administración.
    Route::middleware('rol:admin')->group(function () {
        Route::get('ventas/papelera', [VentaController::class, 'papelera'])->name('ventas.papelera');
        Route::delete('ventas/{venta}', [VentaController::class, 'destroy'])->whereNumber('venta')->name('ventas.destroy');
        Route::post('ventas/{id}/restaurar', [VentaController::class, 'restaurar'])->whereNumber('id')->name('ventas.restaurar');

        Route::get('cotizaciones/papelera', [CotizacionController::class, 'papelera'])->name('cotizaciones.papelera');
        Route::post('cotizaciones/{id}/restaurar', [CotizacionController::class, 'restaurar'])
            ->whereNumber('id')->name('cotizaciones.restaurar');

        Route::get('pedidos/papelera', [PedidoController::class, 'papelera'])->name('pedidos.papelera');
        Route::post('pedidos/{id}/restaurar', [PedidoController::class, 'restaurar'])->whereNumber('id')->name('pedidos.restaurar');

        Route::delete('clientes/{cliente}', [ClienteController::class, 'destroy'])->whereNumber('cliente')->name('clientes.destroy');
        Route::get('clientes/papelera', [ClienteController::class, 'papelera'])->name('clientes.papelera');
        Route::post('clientes/{id}/restaurar', [ClienteController::class, 'restaurar'])->whereNumber('id')->name('clientes.restaurar');
    });
});
