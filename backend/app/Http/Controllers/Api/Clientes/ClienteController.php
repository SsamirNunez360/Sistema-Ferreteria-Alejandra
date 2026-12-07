<?php

namespace App\Http\Controllers\Api\Clientes;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cliente\ClienteRequest;
use App\Http\Resources\ClienteResource;
use App\Models\Cliente;
use App\Services\Clientes\Abonos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Módulo 4 · Clientes y crédito (API).
 * Body: {nombre, identidad?, telefono?, direccion?, limite_credito? (solo admin), activo?}
 */
class ClienteController extends Controller
{
    public function __construct(private Abonos $abonos) {}

    /** GET /api/clientes ?buscar= &credito=con_saldo|al_dia|contado &activo= &orden=nombre|-saldo &per_page= */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['credito' => ['nullable', 'in:con_saldo,al_dia,contado'], 'activo' => ['nullable', 'boolean']]);

        return ClienteResource::collection(Cliente::query()->filtrar($request)
            ->conCredito($request->query('credito'))
            ->when($request->filled('activo'), fn ($q) => $q->where('activo', $request->boolean('activo')))
            ->paginate($this->porPagina($request))->withQueryString());
    }

    /** Incluye el estado de cuenta: ventas al crédito con sus abonos. */
    public function show(int $id): ClienteResource
    {
        return new ClienteResource(Cliente::with(['ventas' => fn ($q) => $q->where('forma_pago', 'credito')->orderByDesc('fecha'), 'ventas.abonos'])->findOrFail($id));
    }

    public function store(ClienteRequest $request): JsonResponse
    {
        $cliente = new Cliente;
        $cliente->forceFill($request->datos())->save();

        return (new ClienteResource($cliente->refresh()))->response()->setStatusCode(201);
    }

    public function update(ClienteRequest $request, int $id): ClienteResource
    {
        $cliente = Cliente::findOrFail($id);
        $cliente->forceFill($request->datos())->save();

        return new ClienteResource($cliente);
    }

    /** POST /api/clientes/{id}/abonos  {monto, nota?}: se aplica a las ventas más antiguas primero. */
    public function abonar(Request $request, int $id): JsonResponse
    {
        $datos = $request->validate(['monto' => ['required', 'numeric', 'min:0.01', 'max:9999999'], 'nota' => ['nullable', 'string', 'max:200']]);
        $abonos = $this->abonos->abonarCuenta(Cliente::findOrFail($id), (float) $datos['monto'], $datos['nota'] ?? null);

        return response()->json([
            'abonos' => $abonos->map(fn ($a) => ['id' => $a->id, 'venta' => $a->venta->numero, 'monto' => (float) $a->monto, 'fecha' => $a->fecha->toDateString()]),
            'saldo' => (float) Cliente::findOrFail($id)->saldo,
        ], 201);
    }

    /** 409 si tiene saldo pendiente. */
    public function destroy(int $id): Response
    {
        $this->enviarAPapelera(Cliente::class, $id);

        return response()->noContent();
    }

    public function papelera(Request $request): AnonymousResourceCollection
    {
        return ClienteResource::collection(Cliente::onlyTrashed()->buscar($request->query('buscar'))
            ->orderByDesc('deleted_at')->paginate($this->porPagina($request))->withQueryString());
    }

    public function restaurar(int $id): ClienteResource
    {
        return new ClienteResource($this->sacarDePapelera(Cliente::class, $id));
    }
}
