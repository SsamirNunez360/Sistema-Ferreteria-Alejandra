<?php

namespace App\Http\Controllers\Web\Panel;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use App\Services\Pedidos\Pedidos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Módulo 3 · Pedidos en línea (panel). Administrador y vendedor los atienden: confirmar,
 * marcar listos y cancelar. La papelera es del administrador. La entrega se hace en Ventas.
 */
class PedidoController extends Controller
{
    public function __construct(private Pedidos $pedidos) {}

    /** ?buscar= (número, nombre o teléfono) &estado= &desde= &hasta= */
    public function index(Request $request): View
    {
        $this->pedidos->liberarVencidos();
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:80'], 'estado' => ['nullable', Rule::in(array_keys(Pedido::ESTADOS))],
            'desde' => ['nullable', 'date'], 'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        // Los abiertos primero (los que hay que atender) y dentro de ellos, los más antiguos.
        $pedidos = Pedido::withCount('detalles')->filtrar($filtros)
            ->orderByRaw("case when estado in ('recibido', 'confirmado', 'listo') then 0 else 1 end")
            ->orderByRaw("case when estado in ('recibido', 'confirmado', 'listo') then id else -id end")
            ->paginate($this->porPagina($request))->withQueryString();

        return view('panel.pedidos.index', [
            'pedidos' => $pedidos,
            'filtrando' => array_filter($filtros) !== [],
            'conteo' => Pedido::whereIn('estado', Pedido::ABIERTOS)->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado'),
        ]);
    }

    public function show(Pedido $pedido): View
    {
        $this->pedidos->liberarVencidos();
        $pedido->refresh()->load(['detalles.producto', 'creador', 'editor']);

        return view('panel.pedidos.show', compact('pedido'));
    }

    /** PATCH /panel/pedidos/{pedido}/estado  estado=confirmado|listo|cancelado */
    public function estado(Request $request, Pedido $pedido): RedirectResponse
    {
        $datos = $request->validate(['estado' => ['required', Rule::in(['confirmado', 'listo', 'cancelado'])]]);
        $pedido = $this->pedidos->cambiarEstado($pedido, $datos['estado']);

        $mensaje = match ($pedido->estado) {
            'confirmado' => "Pedido {$pedido->numero} confirmado. Avise al cliente cuando esté listo.",
            'listo' => "Pedido {$pedido->numero} listo para recoger.",
            default => "Se canceló el pedido {$pedido->numero} y se liberó la existencia apartada.",
        };

        return redirect()->route('panel.pedidos.show', $pedido)->with('estado', $mensaje);
    }

    /** Enviar a la papelera: cancela y libera lo apartado; 409 si ya se entregó. */
    public function destroy(Pedido $pedido): RedirectResponse
    {
        $this->verificarEliminable($pedido);
        $this->pedidos->enviarAPapelera($pedido->id);

        return redirect()->route('panel.pedidos.index')->with('estado', "Se envió el pedido {$pedido->numero} a la papelera.");
    }

    public function papelera(Request $request): View
    {
        $pedidos = Pedido::onlyTrashed()->with('eliminador')->filtrar($request->only('buscar'))
            ->orderByDesc('deleted_at')->paginate($this->porPagina($request))->withQueryString();

        return view('panel.pedidos.papelera', compact('pedidos'));
    }

    /** Vuelve como cancelado: la existencia ya se liberó y no se aparta de nuevo. */
    public function restaurar(int $id): RedirectResponse
    {
        $pedido = $this->sacarDePapelera(Pedido::class, $id);

        return redirect()->route('panel.pedidos.show', $pedido)->with('estado', "Se restauró el pedido {$pedido->numero} como cancelado.");
    }
}
