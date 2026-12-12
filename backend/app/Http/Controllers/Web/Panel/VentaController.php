<?php

namespace App\Http\Controllers\Web\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Venta\VentaRequest;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\Ventas\Anulaciones;
use App\Services\Ventas\HistorialVentas;
use App\Services\Ventas\Ventas;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class VentaController extends Controller
{
    public function index(Request $request, HistorialVentas $historial): View
    {
        $ventas = $historial->consultar($request, $this->porPagina($request));

        return view($request->ajax() ? 'panel.ventas._tabla' : 'panel.ventas.index', compact('ventas'));
    }

    public function papelera(Request $request, HistorialVentas $historial): View
    {
        $ventas = $historial->consultar($request, $this->porPagina($request), anuladas: true);
        $anuladas = true;

        return view($request->ajax() ? 'panel.ventas._tabla' : 'panel.ventas.index', compact('ventas', 'anuladas'));
    }

    public function destroy(Venta $venta, Anulaciones $anulaciones): RedirectResponse
    {
        $anulaciones->anular($venta);

        return to_route('panel.ventas.papelera')->with('estado', "Se anuló la venta {$venta->numero}.");
    }

    public function restaurar(int $id, Anulaciones $anulaciones): RedirectResponse
    {
        $venta = $anulaciones->restaurar(Venta::onlyTrashed()->findOrFail($id));

        return to_route('panel.ventas.show', $venta)->with('estado', "Se restauró la venta {$venta->numero}.");
    }

    public function create(Request $request): View
    {
        $datos = $request->validate([
            'pedido_id' => ['nullable', 'integer', 'min:1', 'prohibits:cotizacion_id'],
            'cotizacion_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $origen = match (true) {
            isset($datos['pedido_id']) => Pedido::where('estado', 'listo')->findOrFail($datos['pedido_id']),
            isset($datos['cotizacion_id']) => Cotizacion::where('estado', 'vigente')->whereDate('vence_el', '>=', today())->findOrFail($datos['cotizacion_id']),
            default => null,
        };

        $origen?->load('detalles.producto');
        $productos = $origen ? collect() : Producto::orderBy('nombre')
            ->get(['id', 'codigo', 'codigo_barras', 'nombre', 'precio', 'unidad', 'existencia', 'existencia_reservada'])
            ->map(fn (Producto $p) => [
                'id' => $p->id, 'codigo' => $p->codigo, 'barras' => $p->codigo_barras,
                'nombre' => $p->nombre, 'precio' => (float) $p->precio,
                'disponible' => $p->disponible(), 'fraccionable' => $p->admiteDecimales(),
            ]);
        $clientes = Cliente::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'limite_credito', 'saldo']);

        return view('panel.ventas.create', compact('origen', 'productos', 'clientes'));
    }

    public function store(VentaRequest $request, Ventas $ventas): RedirectResponse
    {
        $venta = $ventas->cobrar($request->validated());

        return redirect()->route('panel.ventas.show', $venta)->with('estado', "Se registró la venta {$venta->numero}.");
    }

    public function show(Venta $venta): View
    {
        $venta->load(['cliente', 'detalles.producto', 'creador', 'pedido', 'cotizacion']);

        return view('panel.ventas.show', compact('venta'));
    }

    public function imprimir(Venta $venta): View
    {
        $venta->load(['cliente', 'detalles.producto', 'creador', 'pedido', 'cotizacion']);

        return view('panel.ventas.imprimir', compact('venta'));
    }

    public function pdf(Venta $venta): Response
    {
        $venta->load(['cliente', 'detalles.producto', 'creador', 'pedido', 'cotizacion']);

        return Pdf::loadView('panel.ventas.imprimir', ['venta' => $venta, 'esPdf' => true])
            ->setPaper('letter')->download("Comprobante-{$venta->numero}.pdf");
    }
}
