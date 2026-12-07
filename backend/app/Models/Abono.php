<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pago a una venta al crédito (módulo 4). Es historial de dinero: no se edita ni se elimina.
 * Se registran con App\Services\Clientes\Abonos.
 */
class Abono extends Model
{
    use RegistraBitacora;

    protected $table = 'abonos';

    protected function casts(): array
    {
        return ['monto' => 'decimal:2', 'fecha' => 'date'];
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class)->withTrashed();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function etiquetaBitacora(): string
    {
        return 'Abono de L '.number_format((float) $this->monto, 2).' a la venta '.$this->venta?->numero;
    }
}
