<?php

namespace App\Http\Controllers\Api\Nucleo;

use App\Http\Controllers\Controller;
use App\Http\Resources\BitacoraResource;
use App\Models\Bitacora;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BitacoraController extends Controller
{
    /**
     * GET /api/bitacora — solo lectura.
     * Filtros: ?user_id= &accion= &modelo= &modelo_id= &desde=AAAA-MM-DD &hasta=AAAA-MM-DD &buscar= &orden=
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'user_id' => ['nullable', 'integer'],
            'modelo_id' => ['nullable', 'integer'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        $entradas = Bitacora::query()
            ->with('usuario')
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', (int) $request->query('user_id')))
            ->when($request->filled('accion'), fn ($q) => $q->where('accion', $request->query('accion')))
            ->when($request->filled('modelo'), fn ($q) => $q->where('modelo', $request->query('modelo')))
            ->when($request->filled('modelo_id'), fn ($q) => $q->where('modelo_id', (int) $request->query('modelo_id')))
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('desde')))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('hasta')))
            ->filtrar($request)
            ->paginate($this->porPagina($request))
            ->withQueryString();

        return BitacoraResource::collection($entradas);
    }

    public function show(int $id): BitacoraResource
    {
        return new BitacoraResource(Bitacora::with('usuario')->findOrFail($id));
    }
}
