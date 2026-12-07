<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Módulo 2 · Cotizaciones. No toca la existencia.
 * - Solo se edita mientras está vigente.
 * - Pasa a vencida al consultarse después de vence_el (sin tareas programadas).
 * - Eliminar = anular: va a la papelera con estado "anulada"; al restaurarla vuelve a vigente o vencida.
 * - "Aceptada" la asigna el POS al convertirla en venta (módulo Ventas).
 */
class Cotizacion extends ModelBase
{
    use RegistraBitacora;

    protected $table = 'cotizaciones';

    public const ESTADOS = ['vigente' => 'Vigente', 'aceptada' => 'Aceptada', 'vencida' => 'Vencida', 'anulada' => 'Anulada'];

    public const VIGENCIAS = [7, 15, 30];

    protected function casts(): array
    {
        return [
            'fecha' => 'date', 'vence_el' => 'date', 'vigencia_dias' => 'integer',
            'subtotal' => 'decimal:2', 'descuento' => 'decimal:2', 'total' => 'decimal:2', 'es_demo' => 'boolean',
            'tasa_isv' => 'decimal:2', 'importe_gravado' => 'decimal:2', 'isv' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        // Se registra antes que ModelBase para que su saveQuietly guarde también el estado.
        static::deleting(fn (Cotizacion $c) => $c->estado = 'anulada');
        static::restoring(fn (Cotizacion $c) => $c->estado = $c->vence_el->isPast() && ! $c->vence_el->isToday() ? 'vencida' : 'vigente');

        parent::booted();
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(CotizacionDetalle::class)->orderBy('id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class)->withTrashed();
    }

    /** Vigentes con vence_el anterior a hoy pasan a vencidas. Se llama al listar o abrir cotizaciones. */
    public static function marcarVencidas(): void
    {
        static::where('estado', 'vigente')->whereDate('vence_el', '<', today())->update(['estado' => 'vencida']);
    }

    public function nombreCliente(): string
    {
        return $this->cliente?->nombre ?? $this->cliente_nombre ?? 'Cliente sin nombre';
    }

    public function editable(): bool
    {
        return $this->estado === 'vigente';
    }

    /** ?buscar= (número o cliente) &estado= &desde= &hasta= */
    public function scopeFiltrar(Builder $query, array $f): Builder
    {
        $texto = trim($f['buscar'] ?? '');

        return $query
            ->when($texto !== '', fn ($q) => $q->where(fn ($q) => $q->where('numero', 'like', "%{$texto}%")
                ->orWhere('cliente_nombre', 'like', "%{$texto}%")
                ->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', "%{$texto}%"))))
            ->when($f['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($f['desde'] ?? null, fn ($q, $desde) => $q->whereDate('fecha', '>=', $desde))
            ->when($f['hasta'] ?? null, fn ($q, $hasta) => $q->whereDate('fecha', '<=', $hasta));
    }

    /** Una cotización aceptada ya es una venta: se anula la venta, no la cotización (409). */
    public function motivoParaNoEliminar(): ?string
    {
        return $this->estado === 'aceptada' ? 'Esta cotización ya se convirtió en venta y no se puede anular.' : null;
    }

    public function etiquetaBitacora(): string
    {
        return "Cotización {$this->numero}";
    }
}
