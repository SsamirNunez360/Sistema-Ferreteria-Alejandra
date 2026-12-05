<?php

namespace App\Services\Inventario;

use App\Models\MovimientoInventario;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Única clase que cambia la existencia de los productos. Cada cambio queda en el kárdex.
 * Las ventas, pedidos y anulaciones la usan dentro de su propia transacción.
 */
class Inventario
{
    /** Entrada o ajuste manual: transacción propia con el producto bloqueado. */
    public function registrar(int $productoId, string $tipo, float $cantidad, ?string $motivo = null): MovimientoInventario
    {
        return DB::transaction(function () use ($productoId, $tipo, $cantidad, $motivo) {
            $producto = Producto::lockForUpdate()->findOrFail($productoId);

            return $this->mover($producto, $tipo, $cantidad, $motivo);
        });
    }

    /**
     * Suma (cantidad positiva) o resta (negativa) existencia y escribe el kárdex.
     * Debe llamarse dentro de una transacción con el producto bloqueado (lockForUpdate).
     */
    public function mover(Producto $producto, string $tipo, float $cantidad, ?string $motivo = null, ?Model $origen = null): MovimientoInventario
    {
        $anterior = (float) $producto->existencia;
        $resultante = round($anterior + $cantidad, 2);

        if ($resultante < 0) {
            $this->fallar("La existencia de «{$producto->nombre}» no alcanza: hay {$this->numero($anterior)}.");
        }

        if ($cantidad < 0 && $tipo === 'ajuste' && $resultante < (float) $producto->existencia_reservada) {
            $this->fallar("No puede dejar menos de {$this->numero($producto->existencia_reservada)}: están apartados por pedidos en línea.");
        }

        $producto->existencia = $resultante;
        $producto->save();

        $movimiento = new MovimientoInventario;
        $movimiento->producto_id = $producto->id;
        $movimiento->tipo = $tipo;
        $movimiento->cantidad = $cantidad;
        $movimiento->existencia_anterior = $anterior;
        $movimiento->existencia_resultante = $resultante;
        $movimiento->motivo = $motivo;
        $movimiento->created_by = Auth::id();
        $origen && $movimiento->origen()->associate($origen);
        $movimiento->save();

        return $movimiento;
    }

    private function numero(float|string $valor): string
    {
        return rtrim(rtrim(number_format((float) $valor, 2, '.', ','), '0'), '.');
    }

    private function fallar(string $mensaje): never
    {
        throw ValidationException::withMessages(['cantidad' => $mensaje]);
    }
}
