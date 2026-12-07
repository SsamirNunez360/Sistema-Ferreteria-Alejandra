<?php

namespace App\Http\Controllers\Web\Tienda;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Support\Carrito;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Carrito de la tienda (sesión). Verifica el disponible al agregar, pero no aparta:
 * lo apartado se decide al enviar el pedido (Pedidos::crear), dentro de una transacción.
 */
class CarritoController extends Controller
{
    public function __construct(private Carrito $carrito) {}

    public function index(): View
    {
        $lineas = $this->carrito->detalle();

        return view('tienda.carrito', [
            'lineas' => $lineas,
            'total' => round($lineas->sum('subtotal'), 2),
            'faltaExistencia' => $lineas->contains(fn ($l) => ! $l['alcanza']),
        ]);
    }

    /** POST /mi-pedido  producto_id, cantidad: suma a lo que ya tenía en el carrito. */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate(['producto_id' => ['required', 'integer'], 'cantidad' => ['required', 'numeric', 'min:0.01', 'max:999']]);
        $producto = Producto::enTienda()->findOrFail($datos['producto_id']);

        if (! $this->carrito->cantidad($producto->id) && $this->carrito->totalProductos() >= Carrito::MAX_PRODUCTOS) {
            return back()->with('error', 'Su pedido ya tiene '.Carrito::MAX_PRODUCTOS.' productos distintos. Envíelo y haga otro si necesita más.');
        }

        $cantidad = $this->carrito->cantidad($producto->id) + (float) $datos['cantidad'];
        $this->validarCantidad($producto, $cantidad);
        $this->carrito->poner($producto->id, $cantidad);

        return back()->with('agregado', $producto->nombre);
    }

    /** PATCH /mi-pedido/{producto}  cantidad: reemplaza la cantidad. */
    public function update(Request $request, int $producto): RedirectResponse
    {
        $datos = $request->validate(['cantidad' => ['required', 'numeric', 'min:0.01', 'max:999']]);
        $producto = Producto::enTienda()->findOrFail($producto);

        $this->validarCantidad($producto, (float) $datos['cantidad']);
        $this->carrito->poner($producto->id, (float) $datos['cantidad']);

        return redirect()->route('tienda.carrito')->with('estado', "Se actualizó la cantidad de «{$producto->nombre}».");
    }

    public function destroy(int $producto): RedirectResponse
    {
        $this->carrito->quitar($producto);

        return redirect()->route('tienda.carrito')->with('estado', 'Se quitó el producto de su pedido.');
    }

    private function validarCantidad(Producto $producto, float $cantidad): void
    {
        if (! $producto->admiteDecimales() && floor($cantidad) != $cantidad) {
            $this->detener("«{$producto->nombre}» se vende solo por unidades completas.", 422);
        }

        $disponible = $producto->disponible();
        if ($cantidad > $disponible) {
            $this->detener($disponible > 0
                ? "De «{$producto->nombre}» hay ".rtrim(rtrim(number_format($disponible, 2), '0'), '.').' disponibles. Ajuste la cantidad.'
                : "«{$producto->nombre}» está agotado.", 422);
        }
    }
}
