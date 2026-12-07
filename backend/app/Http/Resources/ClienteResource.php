<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClienteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'identidad' => $this->identidad,
            'telefono' => $this->telefono,
            'direccion' => $this->direccion,
            'limite_credito' => (float) $this->limite_credito,
            'saldo' => (float) $this->saldo,
            'credito_disponible' => $this->creditoDisponible(),
            'activo' => $this->activo,
            'ventas_credito' => $this->whenLoaded('ventas', fn () => $this->ventas->map(fn ($v) => [
                'id' => $v->id,
                'numero' => $v->numero,
                'fecha' => $v->fecha?->toIso8601String(),
                'total' => (float) $v->total,
                'pagado' => (float) $v->pagado,
                'pendiente' => $v->pendiente(),
                'estado' => $v->estado,
                'abonos' => $v->relationLoaded('abonos') ? $v->abonos->map(fn ($a) => [
                    'id' => $a->id, 'monto' => (float) $a->monto, 'fecha' => $a->fecha->toDateString(), 'nota' => $a->nota,
                ]) : null,
            ])),
            'es_demo' => $this->es_demo,
            'auditoria' => new AuditoriaResource($this->resource),
        ];
    }
}
