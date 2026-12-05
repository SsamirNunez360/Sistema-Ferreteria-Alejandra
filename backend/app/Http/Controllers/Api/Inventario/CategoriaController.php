<?php

namespace App\Http\Controllers\Api\Inventario;

use App\Http\Controllers\Controller;
use App\Http\Requests\Categoria\CategoriaRequest;
use App\Http\Resources\CategoriaResource;
use App\Models\Categoria;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Categorías: lista de apoyo de Productos (no es un módulo).
 */
class CategoriaController extends Controller
{
    /** GET /api/categorias ?buscar= &visible= */
    public function index(Request $request): AnonymousResourceCollection
    {
        $categorias = Categoria::withCount('productos')->buscar($request->query('buscar'))
            ->when($request->filled('visible'), fn ($q) => $q->where('visible', $request->boolean('visible')))
            ->orderBy('orden')->orderBy('nombre')
            ->paginate($this->porPagina($request))->withQueryString();

        return CategoriaResource::collection($categorias);
    }

    public function store(CategoriaRequest $request): JsonResponse
    {
        $categoria = (new Categoria)->guardarDatos($request->validated());

        return (new CategoriaResource($categoria))->response()->setStatusCode(201);
    }

    public function update(CategoriaRequest $request, int $id): CategoriaResource
    {
        return new CategoriaResource(Categoria::findOrFail($id)->guardarDatos($request->validated()));
    }

    /** 409 si tiene productos. */
    public function destroy(int $id): Response
    {
        $this->enviarAPapelera(Categoria::class, $id);

        return response()->noContent();
    }

    public function restaurar(int $id): CategoriaResource
    {
        return new CategoriaResource($this->sacarDePapelera(Categoria::class, $id));
    }
}
