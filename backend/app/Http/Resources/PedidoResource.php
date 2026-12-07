<?php

namespace App\Http\Resources;

use App\Models\Pedido;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PedidoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $personal = $request->user() !== null; // El público no ve la auditoría.

        return [
            'id' => $this->id,
            'numero' => $this->numero,
            'fecha' => $this->created_at?->toIso8601String(),
            'cliente' => ['nombre' => $this->cliente_nombre, 'telefono' => $this->cliente_telefono],
            'estado' => $this->estado,
            'estado_texto' => Pedido::ESTADOS[$this->estado],
            'total' => (float) $this->total,
            'notas' => $this->notas,
            'detalles' => $this->whenLoaded('detalles', fn () => $this->detalles->map(fn ($d) => [
                'producto_id' => $d->producto_id,
                'codigo' => $d->producto?->codigo,
                'producto' => $d->producto?->nombre,
                'unidad' => Producto::UNIDADES[$d->producto?->unidad] ?? null,
                'cantidad' => (float) $d->cantidad,
                'precio_unitario' => (float) $d->precio_unitario,
                'subtotal' => (float) $d->subtotal,
            ])),
            'productos_count' => $this->whenCounted('detalles'),
            'es_demo' => $this->when($personal, $this->es_demo),
            'auditoria' => $this->when($personal, fn () => new AuditoriaResource($this->resource)),
        ];
    }
}
