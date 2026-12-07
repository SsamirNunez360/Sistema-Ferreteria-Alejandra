<?php

namespace App\Support;

/**
 * ISV de Honduras (tasa general 15 %, en config/tienda.php → TIENDA_ISV).
 * Los precios de la tienda YA incluyen el impuesto: aquí solo se desglosa el total.
 */
class Isv
{
    public static function tasa(): float
    {
        return (float) config('tienda.isv', 15);
    }

    /** @return array{tasa_isv: float, importe_gravado: float, isv: float} */
    public static function desglosar(float $total, ?float $tasa = null): array
    {
        $tasa ??= self::tasa();
        $gravado = round($total / (1 + $tasa / 100), 2);

        return ['tasa_isv' => $tasa, 'importe_gravado' => $gravado, 'isv' => round($total - $gravado, 2)];
    }
}
