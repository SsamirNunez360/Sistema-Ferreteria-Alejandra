<?php

namespace App\Http\Controllers\Api\Tienda;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Existencia en tiempo real para la tienda pública (sin token).
 * Solo responde por productos publicados de categorías visibles y no expone
 * datos internos: ni la existencia total, ni lo apartado, ni la auditoría.
 * La ficha y el catálogo la consultan cada pocos segundos (sondeo corto).
 */
class DisponibilidadController extends Controller
{
    /** GET /api/productos/{id}/disponible */
    public function show(int $id): JsonResponse
    {
        $producto = Producto::enTienda()->findOrFail($id);

        return response()->json(['data' => $this->datos($producto)])->header('Cache-Control', 'no-store');
    }

    /** GET /api/tienda/disponibilidad?ids=1,2,3 (máximo 48): una sola petición para todo el catálogo visible. */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['ids' => ['required', 'string', 'regex:/^\d+(,\d+){0,47}$/']]);

        $ids = array_map('intval', explode(',', $request->query('ids')));

        $productos = Producto::enTienda()->whereKey($ids)->get()
            ->map(fn (Producto $p) => $this->datos($p))->values();

        return response()->json(['data' => $productos])->header('Cache-Control', 'no-store');
    }

    private function datos(Producto $producto): array
    {
        $estado = $producto->estadoExistencia();

        return [
            'id' => $producto->id,
            'disponible' => $producto->disponible(),
            'estado' => $estado,
            'etiqueta' => Producto::ESTADOS[$estado],
            'precio' => (float) $producto->precio,
            'consultado' => now()->toIso8601String(),
        ];
    }
}
