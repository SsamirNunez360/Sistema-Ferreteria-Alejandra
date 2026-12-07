<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Línea de una venta. Sin borrado lógico: depende de su venta. */
class VentaDetalle extends Model
{
    protected $table = 'venta_detalles';

    protected $fillable = ['producto_id', 'cantidad', 'precio_unitario', 'subtotal'];

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:2', 'precio_unitario' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class)->withTrashed();
    }
}
