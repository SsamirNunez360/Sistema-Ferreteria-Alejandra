<?php

namespace App\Http\Controllers\Api\Nucleo;

use App\Http\Controllers\Controller;
use App\Services\Nucleo\Papelera;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PapeleraController extends Controller
{
    public function __construct(private Papelera $papelera) {}

    /**
     * GET /api/papelera — cuántos registros hay por tipo.
     */
    public function resumen(): JsonResponse
    {
        return response()->json(['data' => $this->papelera->resumen()]);
    }

    /**
     * GET /api/papelera/{tipo}?buscar=&per_page= — registros eliminados de ese tipo.
     */
    public function index(Request $request, string $tipo): JsonResponse
    {
        [$clase, $titulo, $nombre] = $this->papelera->tipo($tipo);

        $pagina = $clase::onlyTrashed()
            ->when($request->filled('buscar'), fn ($q) => $q->where($titulo, 'like', '%'.$request->query('buscar').'%'))
            ->orderByDesc('deleted_at')
            ->paginate($this->porPagina($request))
            ->withQueryString()
            ->through(fn ($r) => [
                'id' => $r->getKey(),
                'titulo' => $r->{$titulo},
                'eliminado_en' => $r->deleted_at?->toIso8601String(),
            ]);

        return response()->json(array_merge(['tipo' => $tipo, 'nombre' => $nombre], $pagina->toArray()));
    }

    /**
     * POST /api/papelera/{tipo}/{id}/restaurar
     */
    public function restaurar(string $tipo, int $id): JsonResponse
    {
        $registro = $this->papelera->restaurar($tipo, $id);

        return response()->json([
            'message' => 'Registro restaurado.',
            'data' => ['tipo' => $tipo, 'id' => $registro->getKey()],
        ]);
    }
}
