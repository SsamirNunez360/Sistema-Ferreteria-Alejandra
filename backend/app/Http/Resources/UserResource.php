<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Nunca devuelve la contraseña ni el remember_token.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'activo' => $this->activo,
            'rol' => $this->whenLoaded('role', fn () => [
                'id' => $this->role->id,
                'nombre' => $this->role->nombre,
                'descripcion' => $this->role->descripcion,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
