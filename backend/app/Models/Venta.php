<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Módulo 5 · Ventas (POS). El vendedor es created_by.
 * Al crédito: pagado empieza en 0 y sube con cada abono; al completar el total pasa a "pagada".
 */
class Venta extends ModelBase
{
    use RegistraBitacora;

    protected $table = 'ventas';

    public const FORMAS_PAGO = ['contado' => 'Contado', 'credito' => 'Crédito'];

    public const ESTADOS = ['pagada' => 'Pagada', 'pendiente' => 'Pendiente'];

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime', 'subtotal' => 'decimal:2', 'descuento' => 'decimal:2', 'total' => 'decimal:2',
            'tasa_isv' => 'decimal:2', 'importe_gravado' => 'decimal:2', 'isv' => 'decimal:2',
            'efectivo_recibido' => 'decimal:2', 'cambio' => 'decimal:2', 'pagado' => 'decimal:2', 'es_demo' => 'boolean',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class)->withTrashed();
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(VentaDetalle::class)->orderBy('id');
    }

    public function abonos(): HasMany
    {
        return $this->hasMany(Abono::class)->orderBy('fecha')->orderBy('id');
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class)->withTrashed();
    }

    public function cotizacion(): BelongsTo
    {
        return $this->belongsTo(Cotizacion::class)->withTrashed();
    }

    /** Lo que falta por pagar. */
    public function pendiente(): float
    {
        return max(0, round((float) $this->total - (float) $this->pagado, 2));
    }

    public function nombreCliente(): string
    {
        return $this->cliente?->nombre ?? $this->pedido?->cliente_nombre ?? $this->cotizacion?->cliente_nombre ?? 'Consumidor final';
    }

    public function etiquetaBitacora(): string
    {
        return "Venta {$this->numero}";
    }
}
