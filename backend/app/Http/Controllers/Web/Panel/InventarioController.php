<?php

namespace App\Http\Controllers\Web\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventario\MovimientoRequest;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Services\Inventario\Inventario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Kárdex (consulta) y registro de entradas de mercadería y ajustes.
 */
class InventarioController extends Controller
{
    /** Kárdex general o de un producto: ?producto_id= &buscar= &tipo= &desde= &hasta= */
    public function index(Request $request): View
    {
        $request->validate(['desde' => ['nullable', 'date'], 'hasta' => ['nullable', 'date', 'after_or_equal:desde']]);

        $movimientos = MovimientoInventario::with(['producto', 'usuario'])->filtrar($request)
            ->paginate($this->porPagina($request))->withQueryString();

        return view('panel.inventario.index', [
            'movimientos' => $movimientos,
            'producto' => $request->filled('producto_id') ? Producto::withTrashed()->find($request->query('producto_id')) : null,
            'filtrando' => collect(['buscar', 'tipo', 'desde', 'hasta'])->contains(fn ($c) => $request->filled($c)),
        ]);
    }

    /** Formulario de entrada o ajuste: ?producto_id= &tipo=entrada|ajuste */
    public function create(Request $request): View
    {
        return view('panel.inventario.create', [
            'tipo' => $request->query('tipo') === 'ajuste' ? 'ajuste' : 'entrada',
            'seleccionado' => (int) $request->query('producto_id'),
            'productos' => Producto::orderBy('nombre')->get(['id', 'codigo', 'nombre', 'unidad', 'existencia', 'existencia_reservada']),
        ]);
    }

    public function store(MovimientoRequest $request, Inventario $inventario): RedirectResponse
    {
        $datos = $request->validated();
        $movimiento = $inventario->registrar($datos['producto_id'], $datos['tipo'], (float) $datos['cantidad'], $datos['motivo'] ?? null);
        $producto = $movimiento->producto;

        $que = $movimiento->tipo === 'entrada' ? 'la entrada' : 'el ajuste';
        $actual = rtrim(rtrim((string) $movimiento->existencia_resultante, '0'), '.');

        return redirect()->route('panel.productos.show', $producto)
            ->with('estado', "Se registró {$que} de «{$producto->nombre}». Existencia actual: {$actual}.");
    }
}
