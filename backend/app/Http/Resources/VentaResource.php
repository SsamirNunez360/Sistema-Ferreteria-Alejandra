<?php

namespace App\Http\Resources;

use App\Models\VentaDetalle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VentaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...$this->only([
                'id', 'numero', 'fecha', 'cliente_id', 'pedido_id', 'cotizacion_id', 'forma_pago',
                'estado', 'subtotal', 'descuento', 'total', 'tasa_isv', 'importe_gravado', 'isv',
                'efectivo_recibido', 'cambio', 'pagado', 'created_by',
            ]),
            'cliente_nombre' => $this->nombreCliente(),
            'pendiente' => $this->pendiente(),
            'productos' => $this->whenLoaded('detalles', fn () => $this->detalles->map(fn (VentaDetalle $linea) => [
                ...$linea->only(['producto_id', 'cantidad', 'precio_unitario', 'subtotal']),
                'nombre' => $linea->producto?->nombre,
            ])),
        ];
    }
}
