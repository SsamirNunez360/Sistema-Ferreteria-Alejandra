<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;

/**
 * Kárdex: cada cambio de existencia de un producto.
 * No se edita ni se borra (sin SoftDeletes): un error se corrige con un ajuste.
 */
class MovimientoInventario extends Model
{
    protected $table = 'movimientos_inventario';

    public const TIPOS = [
        'entrada' => 'Entrada de mercadería',
        'ajuste' => 'Ajuste',
        'venta' => 'Venta',
        'anulacion_venta' => 'Anulación de venta',
    ];

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:2', 'existencia_anterior' => 'decimal:2', 'existencia_resultante' => 'decimal:2'];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class)->withTrashed();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /** La venta u otro registro que generó el movimiento. */
    public function origen(): MorphTo
    {
        return $this->morphTo();
    }

    /** Filtros del kárdex: ?producto_id= &buscar= (código o nombre) &tipo= &desde= &hasta= */
    public function scopeFiltrar(Builder $query, Request $request): Builder
    {
        return $query
            ->when($request->filled('producto_id'), fn ($q) => $q->where('producto_id', (int) $request->query('producto_id')))
            ->when($request->filled('buscar'), fn ($q) => $q->whereHas('producto', fn ($p) => $p->withTrashed()->buscar($request->query('buscar'))))
            ->when($request->filled('tipo'), fn ($q) => $q->where('tipo', $request->query('tipo')))
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('desde')))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('hasta')))
            ->latest('id');
    }
}
