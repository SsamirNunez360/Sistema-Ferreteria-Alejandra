<?php

namespace App\Services\Caja;

use App\Models\User;

class BloqueoCaja
{
    /**
     * Serializa los cobros, abonos y cortes de una misma caja. Se llama antes
     * de bloquear otros registros, dentro de la transacción de la operación.
     */
    public static function tomar(?int $vendedorId): void
    {
        if ($vendedorId !== null) {
            User::withTrashed()->lockForUpdate()->findOrFail($vendedorId);
        }
    }
}
