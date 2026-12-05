<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoriaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'slug' => $this->slug,
            'orden' => $this->orden,
            'visible' => $this->visible,
            'productos' => $this->whenCounted('productos'),
            'auditoria' => new AuditoriaResource($this->resource),
        ];
    }
}
