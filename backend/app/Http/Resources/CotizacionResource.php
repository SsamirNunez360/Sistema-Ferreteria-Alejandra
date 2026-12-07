<?php

namespace App\Http\Resources;

use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CotizacionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero' => $this->numero,
            'fecha' => $this->fecha?->toDateString(),
            'cliente' => [
                'id' => $this->cliente_id,
                'nombre' => $this->nombreCliente(),
                'registrado' => $this->cliente_id !== null,
            ],
            'vigencia_dias' => $this->vigencia_dias,
            'vence_el' => $this->vence_el?->toDateString(),
            'estado' => $this->estado,
            'subtotal' => (float) $this->subtotal,
            'descuento' => (float) $this->descuento,
            'tasa_isv' => (float) $this->tasa_isv,
            'importe_gravado' => (float) $this->importe_gravado,
            'isv' => (float) $this->isv,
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
            'es_demo' => $this->es_demo,
            'auditoria' => new AuditoriaResource($this->resource),
        ];
    }
}
