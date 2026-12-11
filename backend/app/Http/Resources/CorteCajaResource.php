<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CorteCajaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...$this->only(['id', 'efectivo_esperado', 'efectivo_contado', 'diferencia', 'resultado', 'nota', 'created_by', 'created_at']),
            'fecha' => $this->fecha->toDateString(),
            'vendedor' => $this->whenLoaded('creador', fn () => $this->creador?->name),
        ];
    }
}
