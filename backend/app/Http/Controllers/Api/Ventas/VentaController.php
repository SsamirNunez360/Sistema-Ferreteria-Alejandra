<?php

namespace App\Http\Controllers\Api\Ventas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Venta\VentaRequest;
use App\Http\Resources\VentaResource;
use App\Models\Venta;
use App\Services\Ventas\HistorialVentas;
use App\Services\Ventas\Ventas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class VentaController extends Controller
{
    public function index(Request $request, HistorialVentas $historial): AnonymousResourceCollection
    {
        return VentaResource::collection($historial->consultar($request, $this->porPagina($request)));
    }

    public function store(VentaRequest $request, Ventas $ventas): JsonResponse
    {
        return new VentaResource($ventas->cobrar($request->validated()))->response()->setStatusCode(201);
    }

    public function show(Venta $venta): VentaResource
    {
        return new VentaResource($venta->load(['cliente', 'detalles.producto', 'pedido', 'cotizacion']));
    }
}
