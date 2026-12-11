<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Builder;

class CorteCaja extends ModelBase
{
    use RegistraBitacora;

    protected $table = 'cortes_caja';

    public const RESULTADOS = ['cuadrado' => 'Cuadrado', 'faltante' => 'Faltante', 'sobrante' => 'Sobrante'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'efectivo_esperado' => 'decimal:2',
            'efectivo_contado' => 'decimal:2',
            'diferencia' => 'decimal:2',
        ];
    }

    public function scopeVisiblePara(Builder $consulta, User $usuario): Builder
    {
        return $consulta->when(! $usuario->tieneRol('admin'), fn ($q) => $q->where('created_by', $usuario->id));
    }

    public function etiquetaBitacora(): string
    {
        return 'Corte de caja #'.$this->id;
    }
}
