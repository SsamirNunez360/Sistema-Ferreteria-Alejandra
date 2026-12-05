<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BitacoraResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fecha' => $this->created_at?->toIso8601String(),
            'accion' => $this->accion,
            'modelo' => $this->modelo,
            'modelo_id' => $this->modelo_id,
            'descripcion' => $this->descripcion,
            'antes' => $this->antes,
            'despues' => $this->despues,
            'ip' => $this->ip,
            'usuario' => $this->whenLoaded('usuario', fn () => $this->usuario ? [
                'id' => $this->usuario->id,
                'username' => $this->usuario->username,
                'name' => $this->usuario->name,
            ] : null),
        ];
    }
}
