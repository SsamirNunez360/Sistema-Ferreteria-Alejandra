<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'codigo_barras' => $this->codigo_barras,
            'nombre' => $this->nombre,
            'slug' => $this->slug,
            'marca' => $this->marca,
            'descripcion' => $this->descripcion,
            'categoria' => $this->whenLoaded('categoria', fn () => ['id' => $this->categoria->id, 'nombre' => $this->categoria->nombre]),
            'unidad' => $this->unidad,
            'precio' => (float) $this->precio,
            'existencia' => (float) $this->existencia,
            'existencia_reservada' => (float) $this->existencia_reservada,
            'existencia_minima' => (float) $this->existencia_minima,
            'disponible' => $this->disponible(),
            'estado' => $this->estadoExistencia(),
            'foto_url' => $this->fotoUrl(),
            'publicado' => $this->publicado,
            'es_demo' => $this->es_demo,
            'auditoria' => new AuditoriaResource($this->resource),
        ];
    }
}
