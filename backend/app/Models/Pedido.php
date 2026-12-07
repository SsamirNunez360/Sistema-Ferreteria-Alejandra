<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Módulo 3 · Pedidos en línea. Los hace el visitante desde la tienda y apartan existencia
 * (productos.existencia_reservada) mientras están abiertos. Los cambios pasan por App\Services\Pedidos\Pedidos.
 * - recibido → confirmado → listo → entregado (la entrega crea la venta en el módulo Ventas).
 * - Cancelar, enviar a la papelera o dejar vencer un pedido recibido libera lo apartado.
 */
class Pedido extends ModelBase
{
    use RegistraBitacora;

    protected $table = 'pedidos';

    public const ESTADOS = [
        'recibido' => 'Recibido', 'confirmado' => 'Confirmado', 'listo' => 'Listo para recoger',
        'entregado' => 'Entregado', 'cancelado' => 'Cancelado',
    ];

    /** Estados que apartan existencia. */
    public const ABIERTOS = ['recibido', 'confirmado', 'listo'];

    /** A qué estado puede pasar cada uno desde el panel. "Entregado" lo asigna Ventas. */
    public const SIGUIENTES = [
        'recibido' => ['confirmado', 'cancelado'],
        'confirmado' => ['listo', 'cancelado'],
        'listo' => ['cancelado'],
        'entregado' => [],
        'cancelado' => [],
    ];

    protected function casts(): array
    {
        return ['total' => 'decimal:2', 'es_demo' => 'boolean'];
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(PedidoDetalle::class)->orderBy('id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class)->withTrashed();
    }

    public function abierto(): bool
    {
        return in_array($this->estado, self::ABIERTOS, true);
    }

    /** @return list<string> */
    public function siguientes(): array
    {
        return self::SIGUIENTES[$this->estado] ?? [];
    }

    /** Teléfono con formato 9999-9999. */
    public function telefonoLegible(): string
    {
        return substr($this->cliente_telefono, 0, 4).'-'.substr($this->cliente_telefono, 4);
    }

    /** ?buscar= (número, nombre o teléfono) &estado= &desde= &hasta= */
    public function scopeFiltrar(Builder $query, array $f): Builder
    {
        $texto = trim($f['buscar'] ?? '');
        $digitos = preg_replace('/\D/', '', $texto);

        return $query
            ->when($texto !== '', fn ($q) => $q->where(fn ($q) => $q->where('numero', 'like', "%{$texto}%")
                ->orWhere('cliente_nombre', 'like', "%{$texto}%")
                ->when($digitos !== '', fn ($q) => $q->orWhere('cliente_telefono', 'like', "%{$digitos}%"))))
            ->when($f['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($f['desde'] ?? null, fn ($q, $desde) => $q->whereDate('created_at', '>=', $desde))
            ->when($f['hasta'] ?? null, fn ($q, $hasta) => $q->whereDate('created_at', '<=', $hasta));
    }

    /** Un pedido entregado ya es una venta: se anula la venta, no el pedido (409). */
    public function motivoParaNoEliminar(): ?string
    {
        return $this->estado === 'entregado' ? 'Este pedido ya se entregó y es una venta. Anule la venta si hace falta.' : null;
    }

    public function etiquetaBitacora(): string
    {
        return "Pedido {$this->numero}";
    }
}
