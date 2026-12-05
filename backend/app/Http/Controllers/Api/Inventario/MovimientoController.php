<?php

namespace App\Http\Controllers\Api\Inventario;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventario\MovimientoRequest;
use App\Http\Resources\MovimientoResource;
use App\Models\MovimientoInventario;
use App\Services\Inventario\Inventario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Kárdex (solo lectura) y registro de entradas y ajustes.
 */
class MovimientoController extends Controller
{
    /** GET /api/inventario/movimientos ?producto_id= &buscar= &tipo= &desde= &hasta= &per_page= */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'tipo' => ['nullable', 'in:'.implode(',', array_keys(MovimientoInventario::TIPOS))],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        $movimientos = MovimientoInventario::with(['producto', 'usuario'])->filtrar($request)
            ->paginate($this->porPagina($request))->withQueryString();

        return MovimientoResource::collection($movimientos);
    }

    /** POST /api/inventario/movimientos {producto_id, tipo: entrada|ajuste, cantidad, motivo} */
    public function store(MovimientoRequest $request, Inventario $inventario): JsonResponse
    {
        $datos = $request->validated();
        $movimiento = $inventario->registrar($datos['producto_id'], $datos['tipo'], (float) $datos['cantidad'], $datos['motivo'] ?? null);

        return (new MovimientoResource($movimiento->load(['producto', 'usuario'])))->response()->setStatusCode(201);
    }
}
