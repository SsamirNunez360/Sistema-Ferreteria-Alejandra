<?php

namespace App\Http\Controllers\Api\Caja;

use App\Http\Controllers\Controller;
use App\Http\Requests\Caja\CorteCajaRequest;
use App\Http\Resources\CorteCajaResource;
use App\Services\Caja\CortesCaja;
use App\Services\Caja\HistorialCortes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CorteCajaController extends Controller
{
    public function index(Request $request, HistorialCortes $historial): AnonymousResourceCollection
    {
        return CorteCajaResource::collection($historial->consultar($request, $this->porPagina($request)));
    }

    public function resumen(Request $request, CortesCaja $caja): JsonResponse
    {
        return response()->json(['data' => $caja->resumen($request->user())]);
    }

    public function store(CorteCajaRequest $request, CortesCaja $caja): JsonResponse
    {
        $corte = $caja->cerrar($request->user(), (float) $request->validated('efectivo_contado'), $request->validated('nota'));

        return new CorteCajaResource($corte)->response()->setStatusCode(201);
    }

    public function show(Request $request, HistorialCortes $historial, int $id): CorteCajaResource
    {
        return new CorteCajaResource($historial->buscar($request->user(), $id));
    }
}
