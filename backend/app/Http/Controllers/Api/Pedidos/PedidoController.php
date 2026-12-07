<?php

namespace App\Http\Controllers\Api\Pedidos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pedido\PedidoRequest;
use App\Http\Resources\PedidoResource;
use App\Models\Pedido;
use App\Services\Pedidos\Pedidos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Módulo 3 · Pedidos en línea (API).
 * Público: POST /api/tienda/pedidos y GET /api/tienda/pedidos/consultar.
 * Personal: listar, ver, cambiar estado, papelera y restaurar.
 */
class PedidoController extends Controller
{
    public function __construct(private Pedidos $pedidos) {}

    /** POST /api/tienda/pedidos  {cliente_nombre, cliente_telefono, notas?, productos: [{producto_id, cantidad}]} */
    public function store(PedidoRequest $request): JsonResponse
    {
        $pedido = $this->pedidos->crear($request->validated(), $request->lineas());

        return (new PedidoResource($pedido))->response()->setStatusCode(201);
    }

    /** GET /api/tienda/pedidos/consultar ?numero=P-000001 &telefono=99999999 (404 si no coinciden). */
    public function consultar(Request $request): PedidoResource
    {
        $datos = $request->validate(['numero' => ['required', 'string', 'max:12'], 'telefono' => ['required', 'regex:/^\d{8}$/']]);

        return new PedidoResource(Pedido::with('detalles.producto')
            ->where('numero', mb_strtoupper($datos['numero']))->where('cliente_telefono', $datos['telefono'])->firstOrFail());
    }

    /** GET /api/pedidos ?buscar= &estado= &desde= &hasta= &per_page= */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->pedidos->liberarVencidos();
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:80'], 'estado' => ['nullable', Rule::in(array_keys(Pedido::ESTADOS))],
            'desde' => ['nullable', 'date'], 'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        return PedidoResource::collection(Pedido::withCount('detalles')->filtrar($filtros)->orderByDesc('id')
            ->paginate($this->porPagina($request))->withQueryString());
    }

    public function show(int $id): PedidoResource
    {
        $this->pedidos->liberarVencidos();

        return new PedidoResource(Pedido::with('detalles.producto')->findOrFail($id));
    }

    /** PATCH /api/pedidos/{id}/estado  {estado: confirmado|listo|cancelado} (422 si el cambio no se permite). */
    public function estado(Request $request, int $id): PedidoResource
    {
        $datos = $request->validate(['estado' => ['required', Rule::in(['confirmado', 'listo', 'cancelado'])]]);

        return new PedidoResource($this->pedidos->cambiarEstado(Pedido::findOrFail($id), $datos['estado'])->load('detalles.producto'));
    }

    /** Papelera: cancela y libera lo apartado; 409 si ya se entregó. */
    public function destroy(int $id): Response
    {
        $this->verificarEliminable(Pedido::findOrFail($id));
        $this->pedidos->enviarAPapelera($id);

        return response()->noContent();
    }

    public function papelera(Request $request): AnonymousResourceCollection
    {
        return PedidoResource::collection(Pedido::onlyTrashed()->filtrar($request->only('buscar'))
            ->orderByDesc('deleted_at')->paginate($this->porPagina($request))->withQueryString());
    }

    public function restaurar(int $id): PedidoResource
    {
        return new PedidoResource($this->sacarDePapelera(Pedido::class, $id)->load('detalles.producto'));
    }
}
