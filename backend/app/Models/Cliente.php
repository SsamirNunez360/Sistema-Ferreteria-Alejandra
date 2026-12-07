<?php

namespace App\Models;

use App\Models\Concerns\Filtrable;
use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Módulo 4 · Clientes y crédito.
 * - limite_credito = 0 → solo compra al contado.
 * - saldo es la suma de lo pendiente de sus ventas al crédito. No se edita: lo cambian
 *   las ventas al crédito (sube) y los abonos o anulaciones (baja), dentro de una transacción.
 */
class Cliente extends ModelBase
{
    use Filtrable, RegistraBitacora;

    /** Campos que se guardan desde el panel y la API (saldo nunca). */
    public const CAMPOS = ['nombre', 'identidad', 'telefono', 'direccion', 'limite_credito', 'activo'];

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

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class);
    }

    public function abonos(): HasManyThrough
    {
        return $this->hasManyThrough(Abono::class, Venta::class);
    }

    /** Lo que todavía puede comprar al crédito. */
    public function creditoDisponible(): float
    {
        return max(0, round((float) $this->limite_credito - (float) $this->saldo, 2));
    }

    public function tieneCredito(): bool
    {
        return (float) $this->limite_credito > 0;
    }

    /** Porcentaje del límite que ya usó (para la barra de la ficha). */
    public function usoCredito(): int
    {
        return $this->tieneCredito() ? (int) min(100, round((float) $this->saldo / (float) $this->limite_credito * 100)) : 0;
    }

    /** DNI 0801-1990-12345 o RTN 0801-1990-123456, como se escribe en Honduras. */
    public function identidadLegible(): ?string
    {
        if (! $this->identidad) {
            return null;
        }

        return substr($this->identidad, 0, 4).'-'.substr($this->identidad, 4, 4).'-'.substr($this->identidad, 8);
    }

    public function telefonoLegible(): ?string
    {
        $t = (string) $this->telefono;

        return strlen($t) === 8 ? substr($t, 0, 4).'-'.substr($t, 4) : ($t ?: null);
    }

    /** ?credito=con_saldo|al_dia|contado &activo=1|0 */
    public function scopeConCredito(Builder $query, ?string $filtro): Builder
    {
        return match ($filtro) {
            'con_saldo' => $query->where('saldo', '>', 0),
            'al_dia' => $query->where('limite_credito', '>', 0)->where('saldo', '<=', 0),
            'contado' => $query->where('limite_credito', '<=', 0),
            default => $query,
        };
    }

    /** No se envía a la papelera si debe dinero (409). */
    public function motivoParaNoEliminar(): ?string
    {
        return (float) $this->saldo > 0
            ? 'Este cliente tiene un saldo pendiente de L '.number_format((float) $this->saldo, 2).'. Registre los abonos antes de eliminarlo.'
            : null;
    }

    public function etiquetaBitacora(): string
    {
        return "Cliente {$this->nombre}";
    }
}
