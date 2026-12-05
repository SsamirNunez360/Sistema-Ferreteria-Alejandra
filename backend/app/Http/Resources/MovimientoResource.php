<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MovimientoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fecha' => $this->created_at?->toIso8601String(),
            'tipo' => $this->tipo,
            'cantidad' => (float) $this->cantidad,
            'existencia_anterior' => (float) $this->existencia_anterior,
            'existencia_resultante' => (float) $this->existencia_resultante,
            'motivo' => $this->motivo,
            'producto' => $this->whenLoaded('producto', fn () => [
                'id' => $this->producto->id, 'codigo' => $this->producto->codigo, 'nombre' => $this->producto->nombre,
            ]),
            'origen' => $this->origen_type ? ['tipo' => class_basename($this->origen_type), 'id' => $this->origen_id] : null,
            'usuario' => $this->whenLoaded('usuario', fn () => $this->usuario?->only(['id', 'username', 'name'])),
        ];
    }
}
