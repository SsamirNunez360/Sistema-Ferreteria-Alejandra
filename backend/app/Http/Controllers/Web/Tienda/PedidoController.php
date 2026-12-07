<?php

namespace App\Http\Controllers\Web\Tienda;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pedido\PedidoRequest;
use App\Models\Pedido;
use App\Services\Pedidos\Pedidos;
use App\Support\Carrito;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Envío y consulta de pedidos desde la tienda. Sin cuenta: el cliente se identifica
 * con el número de pedido y su teléfono.
 */
class PedidoController extends Controller
{
    public function __construct(private Pedidos $pedidos, private Carrito $carrito) {}

    /** POST /pedidos: aparta la existencia y vacía el carrito. Límite "pedidos" por IP y teléfono. */
    public function store(PedidoRequest $request): RedirectResponse
    {
        $pedido = $this->pedidos->crear($request->validated(), $this->carrito->lineas());
        $this->carrito->vaciar();
        session(['pedido_reciente' => $pedido->id]);

        return redirect()->route('tienda.pedido.recibido');
    }

    /** Confirmación, solo para quien acaba de enviarlo (el id queda en su sesión). */
    public function recibido(): View|RedirectResponse
    {
        $pedido = Pedido::with('detalles.producto')->find(session('pedido_reciente'));

        return $pedido ? view('tienda.pedido-recibido', compact('pedido')) : redirect()->route('tienda.consultar');
    }

    /** GET /consultar-pedido ?numero= &telefono=: el número solo no basta para ver un pedido ajeno. */
    public function consultar(Request $request): View
    {
        $datos = $request->validate(['numero' => ['nullable', 'string', 'max:12'], 'telefono' => ['nullable', 'string', 'max:12']]);
        $numero = mb_strtoupper(trim($datos['numero'] ?? ''));
        $telefono = preg_replace('/\D/', '', $datos['telefono'] ?? '');
        $buscando = $numero !== '' || $telefono !== '';

        $pedido = $buscando && $numero !== '' && strlen($telefono) === 8
            ? Pedido::with('detalles.producto')->where('numero', $numero)->where('cliente_telefono', $telefono)->first()
            : null;

        return view('tienda.consultar', compact('pedido', 'buscando'));
    }
}
