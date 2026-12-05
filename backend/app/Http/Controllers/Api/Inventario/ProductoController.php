<?php

namespace App\Http\Controllers\Api\Inventario;

use App\Http\Controllers\Controller;
use App\Http\Requests\Producto\StoreProductoRequest;
use App\Http\Requests\Producto\UpdateProductoRequest;
use App\Http\Resources\ProductoResource;
use App\Models\Producto;
use App\Services\Inventario\Inventario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Módulo 1 · Productos (gestión). Para enviar foto use multipart/form-data
 * (en actualizar: POST con _method=PUT). La existencia cambia con /api/inventario/movimientos.
 */
class ProductoController extends Controller
{
    public function __construct(private Inventario $inventario) {}

    /** GET /api/productos ?buscar= &categoria_id= &existencia=disponible|bajo|agotado &publicado= &orden= &per_page= */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['existencia' => ['nullable', 'in:disponible,bajo,agotado']]);

        $productos = Producto::query()->with('categoria')->filtrar($request)
            ->when($request->filled('categoria_id'), fn ($q) => $q->where('categoria_id', (int) $request->query('categoria_id')))
            ->when($request->filled('publicado'), fn ($q) => $q->where('publicado', $request->boolean('publicado')))
            ->conExistencia($request->query('existencia'))
            ->paginate($this->porPagina($request))->withQueryString();

        return ProductoResource::collection($productos);
    }

    public function show(int $id): ProductoResource
    {
        return new ProductoResource(Producto::with('categoria')->findOrFail($id));
    }

    /** La existencia inicial, si se envía, entra al kárdex como primera entrada. */
    public function store(StoreProductoRequest $request): JsonResponse
    {
        $producto = DB::transaction(function () use ($request) {
            $producto = (new Producto)->guardarDatos($request->validated(), $request->file('foto'));

            if ((float) $request->input('existencia_inicial') > 0) {
                $this->inventario->mover($producto, 'entrada', (float) $request->input('existencia_inicial'), 'Existencia inicial');
            }

            return $producto;
        });

        return (new ProductoResource($producto->load('categoria')))->response()->setStatusCode(201);
    }

    public function update(UpdateProductoRequest $request, int $id): ProductoResource
    {
        $producto = Producto::findOrFail($id)
            ->guardarDatos($request->validated(), $request->file('foto'), $request->boolean('quitar_foto'));

        return new ProductoResource($producto->load('categoria'));
    }

    /** Borrado suave con transacción y deleted_by; 409 si tiene existencia apartada. */
    public function destroy(int $id): Response
    {
        $this->enviarAPapelera(Producto::class, $id);

        return response()->noContent();
    }

    /** GET /api/productos/papelera ?buscar= */
    public function papelera(Request $request): AnonymousResourceCollection
    {
        $productos = Producto::onlyTrashed()->with('categoria')->buscar($request->query('buscar'))
            ->orderByDesc('deleted_at')->paginate($this->porPagina($request))->withQueryString();

        return ProductoResource::collection($productos);
    }

    /** POST /api/productos/{id}/restaurar */
    public function restaurar(int $id): ProductoResource
    {
        return new ProductoResource($this->sacarDePapelera(Producto::class, $id)->load('categoria'));
    }
}
