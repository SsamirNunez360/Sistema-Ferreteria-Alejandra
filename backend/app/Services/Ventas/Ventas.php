<?php

namespace App\Services\Ventas;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\Caja\BloqueoCaja;
use App\Services\Inventario\Inventario;
use App\Support\Isv;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Ventas
{
    public function __construct(private Inventario $inventario) {}

    public function cobrar(array $datos): Venta
    {
        return DB::transaction(function () use ($datos) {
            BloqueoCaja::tomar(Auth::id());
            $pedido = isset($datos['pedido_id']) ? Pedido::lockForUpdate()->find($datos['pedido_id']) : null;
            $cotizacion = isset($datos['cotizacion_id']) ? Cotizacion::lockForUpdate()->find($datos['cotizacion_id']) : null;
            if (isset($datos['pedido_id']) && $pedido?->estado !== 'listo') {
                $this->fallar('pedido_id', 'El pedido debe estar listo para recoger.');
            }
            if (isset($datos['cotizacion_id']) && (! $cotizacion?->editable() || $cotizacion->vence_el->lt(today()))) {
                $this->fallar('cotizacion_id', 'Solo se puede cobrar una cotización vigente.');
            }

            $origen = $pedido ?? $cotizacion;
            $clienteId = $datos['cliente_id'] ?? $origen?->cliente_id;
            $cliente = $clienteId ? Cliente::where('activo', true)->lockForUpdate()->find($clienteId) : null;
            if ($clienteId && ! $cliente) {
                $this->fallar('cliente_id', 'Seleccione un cliente activo.');
            }

            $lineas = $origen ? $origen->detalles()->get()->map->only(['producto_id', 'cantidad', 'precio_unitario', 'subtotal'])->all() : $datos['productos'];
            $ids = array_column($lineas, 'producto_id');
            $productos = Producto::whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($lineas === [] || $productos->count() !== count($ids)) {
                $this->fallar('productos', 'Revise que la venta tenga productos activos y sin repetir.');
            }

            foreach ($lineas as &$linea) {
                $producto = $productos[$linea['producto_id']];
                $cantidad = round((float) $linea['cantidad'], 2);
                $disponible = $pedido ? (float) $producto->existencia_reservada : $producto->disponible();
                if ($cantidad <= 0 || $cantidad > $disponible || (! $producto->admiteDecimales() && floor($cantidad) !== $cantidad)) {
                    $this->fallar('productos', "Revise la cantidad y la existencia de «{$producto->nombre}».");
                }
                $linea['cantidad'] = $cantidad;
                $linea['precio_unitario'] = $origen ? (float) $linea['precio_unitario'] : (float) $producto->precio;
                $linea['subtotal'] = $origen ? (float) $linea['subtotal'] : round($cantidad * $linea['precio_unitario'], 2);
            }
            unset($linea);

            $subtotal = round(array_sum(array_column($lineas, 'subtotal')), 2);
            $descuento = $cotizacion ? (float) $cotizacion->descuento : round((float) ($datos['descuento'] ?? 0), 2);
            $total = round($subtotal - $descuento, 2);
            if ($subtotal > 99999999.99 || $total <= 0) {
                $this->fallar('descuento', 'El total de la venta debe ser positivo y estar dentro del límite permitido.');
            }

            $credito = $datos['forma_pago'] === 'credito';
            $efectivo = $credito ? null : round((float) ($datos['efectivo_recibido'] ?? 0), 2);
            if ($credito && (! $cliente || $total > $cliente->creditoDisponible())) {
                $this->fallar('cliente_id', 'Elija un cliente con crédito disponible suficiente.');
            }
            if (! $credito && $efectivo < $total) {
                $this->fallar('efectivo_recibido', 'El efectivo debe cubrir el total de L '.number_format($total, 2).'.');
            }

            $venta = new Venta;
            $venta->forceFill([
                'fecha' => now(), 'cliente_id' => $cliente?->id,
                'forma_pago' => $datos['forma_pago'], 'subtotal' => $subtotal,
                'descuento' => $descuento, 'total' => $total, 'efectivo_recibido' => $efectivo,
                'cambio' => $credito ? null : round($efectivo - $total, 2),
                'pagado' => $credito ? 0 : $total, 'estado' => $credito ? 'pendiente' : 'pagada',
                'pedido_id' => $pedido?->id, 'cotizacion_id' => $cotizacion?->id,
            ])->forceFill(Isv::desglosar($total, $cotizacion ? (float) $cotizacion->tasa_isv : null));
            $venta->save();
            $venta->numero = 'V-'.str_pad((string) $venta->id, 6, '0', STR_PAD_LEFT);
            $venta->saveQuietly();
            $venta->detalles()->createMany($lineas);

            foreach ($lineas as $linea) {
                $producto = $productos[$linea['producto_id']];
                if ($pedido) {
                    $this->inventario->liberar($producto, $linea['cantidad']);
                }
                $this->inventario->mover($producto, 'venta', -$linea['cantidad'], "Venta {$venta->numero}", $venta);
            }
            if ($credito) {
                $cliente->saldo = round((float) $cliente->saldo + $total, 2);
                $cliente->save();
            }
            if ($origen) {
                $origen->estado = $pedido ? 'entregado' : 'aceptada';
                $origen->save();
            }

            return $venta->load(['detalles.producto', 'cliente', 'pedido', 'cotizacion']);
        }, 3);
    }

    private function fallar(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }
}
