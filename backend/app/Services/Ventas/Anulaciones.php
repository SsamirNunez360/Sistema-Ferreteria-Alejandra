<?php

namespace App\Services\Ventas;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\Caja\BloqueoCaja;
use App\Services\Inventario\Inventario;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class Anulaciones
{
    public function __construct(private Inventario $inventario) {}

    public function anular(Venta $venta): Venta
    {
        return $this->cambiar($venta, restaurar: false);
    }

    public function restaurar(Venta $venta): Venta
    {
        return $this->cambiar($venta, restaurar: true);
    }

    private function cambiar(Venta $venta, bool $restaurar): Venta
    {
        return DB::transaction(function () use ($venta, $restaurar) {
            BloqueoCaja::tomar($venta->created_by);
            // Abonos también bloquea primero al cliente y luego la venta.
            $cliente = $venta->forma_pago === 'credito'
                ? Cliente::withTrashed()->lockForUpdate()->find($venta->cliente_id)
                : null;

            $consulta = $restaurar ? Venta::onlyTrashed() : Venta::query();
            $venta = $consulta->lockForUpdate()->findOrFail($venta->id);
            $pendiente = $venta->pendiente();

            if ($pendiente > 0 && $venta->forma_pago === 'credito') {
                if (! $cliente || $cliente->trashed()) {
                    $this->fallar('cliente', 'Restaure el cliente de la venta antes de actualizar su saldo.');
                }
                if ($restaurar && (! $cliente->activo || $cliente->creditoDisponible() < $pendiente)) {
                    $this->fallar('cliente', 'El cliente debe estar activo y tener crédito disponible para cubrir el saldo pendiente.');
                }
                if (! $restaurar && (float) $cliente->saldo < $pendiente) {
                    $this->fallar('cliente', 'El saldo del cliente no coincide con lo pendiente de la venta.');
                }

                $ajuste = $restaurar ? $pendiente : -$pendiente;
                $cliente->saldo = round((float) $cliente->saldo + $ajuste, 2);
                $cliente->save();
            }

            $detalles = $venta->detalles()->get();
            $productos = Producto::withTrashed()->whereKey($detalles->pluck('producto_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            if ($detalles->isEmpty()) {
                $this->fallar('productos', 'La venta no tiene líneas de productos.');
            }

            foreach ($detalles->groupBy('producto_id') as $id => $lineas) {
                $producto = $productos->get($id);
                $cantidad = round((float) $lineas->sum('cantidad'), 2);

                if (! $producto || $cantidad <= 0) {
                    $this->fallar('productos', 'Revise las existencias y cantidades registradas en esta venta.');
                }
                if ($restaurar && ($producto->trashed() || $producto->disponible() < $cantidad)) {
                    $this->fallar('productos', "«{$producto->nombre}» debe estar activo y tener existencia disponible suficiente.");
                }
                if (! $restaurar && round((float) $producto->existencia + $cantidad, 2) > 99999999.99) {
                    $this->fallar('productos', "La devolución de «{$producto->nombre}» supera el límite de existencia.");
                }

                $this->inventario->mover(
                    $producto,
                    $restaurar ? 'venta' : 'anulacion_venta',
                    $restaurar ? -$cantidad : $cantidad,
                    ($restaurar ? 'Restauración de ' : 'Anulación de ').$venta->numero,
                    $venta,
                );
            }

            $cambio = $restaurar ? $venta->restore() : $venta->delete();
            if (! $cambio) {
                throw new RuntimeException('No se pudo actualizar el estado de la venta.');
            }

            return $venta;
        }, 3);
    }

    private function fallar(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }
}
