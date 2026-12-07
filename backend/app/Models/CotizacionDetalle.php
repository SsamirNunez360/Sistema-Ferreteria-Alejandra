<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea de una cotización. Sin borrado lógico: depende de su cotización.
 * El precio queda congelado al cotizar aunque el producto cambie después.
 */
class CotizacionDetalle extends Model
{
    protected $table = 'cotizacion_detalles';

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
