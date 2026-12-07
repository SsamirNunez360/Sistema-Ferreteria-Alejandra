<?php

namespace App\Models;

use App\Models\Concerns\Filtrable;
use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Módulo 4 · Clientes y crédito. En este commit solo se usa para asociar
 * cotizaciones a un cliente registrado; el CRUD y el crédito llegan con su módulo.
 */
class Cliente extends ModelBase
{
    use Filtrable, RegistraBitacora;

    protected array $buscables = ['nombre', 'identidad', 'telefono'];

    protected array $ordenables = ['nombre', 'saldo', 'created_at'];

    protected function casts(): array
    {
        return ['limite_credito' => 'decimal:2', 'saldo' => 'decimal:2', 'activo' => 'boolean', 'es_demo' => 'boolean'];
    }

    public function cotizaciones(): HasMany
    {
        return $this->hasMany(Cotizacion::class);
    }

    public function etiquetaBitacora(): string
    {
        return "Cliente {$this->nombre}";
    }
}
