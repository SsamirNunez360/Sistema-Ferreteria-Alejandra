<?php

namespace App\Services\Pedidos;

use App\Models\Pedido;
use App\Models\Producto;
use App\Services\Inventario\Inventario;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de negocio de los pedidos en línea. Todo cambio corre en una transacción que bloquea
 * el pedido y sus productos, así dos clientes no pueden apartar la misma última unidad.
 * El precio sale del producto (nunca del navegador) y ya incluye el ISV.
 */
class Pedidos
{
    public function __construct(private Inventario $inventario) {}

    /**
     * Crea el pedido y aparta la existencia de cada producto.
     *
     * @param  array{cliente_nombre: string, cliente_telefono: string, notas?: string|null}  $datos
     * @param  array<int, float|string>  $lineas  producto_id => cantidad
     */
    public function crear(array $datos, array $lineas): Pedido
    {
        if ($lineas === []) {
            throw ValidationException::withMessages(['productos' => 'Su pedido está vacío. Agregue al menos un producto.']);
        }

        $this->liberarVencidos();

        return DB::transaction(function () use ($datos, $lineas) {
            ksort($lineas); // Mismo orden de bloqueo en todas las transacciones: evita bloqueos cruzados.
            $productos = Producto::enTienda()->whereKey(array_keys($lineas))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $detalles = [];
            foreach ($lineas as $id => $cantidad) {
                $producto = $productos->get($id);
                $cantidad = round((float) $cantidad, 2);

                if (! $producto) {
                    throw ValidationException::withMessages(['productos' => 'Un producto de su pedido ya no está a la venta. Quítelo para continuar.']);
                }
                if (! $producto->admiteDecimales() && floor($cantidad) != $cantidad) {
                    throw ValidationException::withMessages(['productos' => "«{$producto->nombre}» se vende solo por unidades completas."]);
                }

                $this->inventario->reservar($producto, $cantidad);
                $detalles[] = [
                    'producto_id' => $producto->id,
                    'cantidad' => $cantidad,
                    'precio_unitario' => (float) $producto->precio,
                    'subtotal' => round($cantidad * (float) $producto->precio, 2),
                ];
            }

            $pedido = new Pedido;
            $pedido->cliente_nombre = trim($datos['cliente_nombre']);
            $pedido->cliente_telefono = preg_replace('/\D/', '', $datos['cliente_telefono']);
            $pedido->notas = filled($datos['notas'] ?? null) ? trim($datos['notas']) : null;
            $pedido->estado = 'recibido';
            $pedido->total = round(array_sum(array_column($detalles, 'subtotal')), 2);
            $pedido->save();

            $pedido->numero = 'P-'.str_pad((string) $pedido->id, 6, '0', STR_PAD_LEFT);
            $pedido->saveQuietly();
            $pedido->detalles()->createMany($detalles);

            return $pedido->load('detalles.producto');
        });
    }

    /** Avanza o cancela un pedido según Pedido::SIGUIENTES. Cancelar libera lo apartado. */
    public function cambiarEstado(Pedido $pedido, string $nuevo): Pedido
    {
        return DB::transaction(function () use ($pedido, $nuevo) {
            $pedido = Pedido::lockForUpdate()->findOrFail($pedido->id);

            if (! in_array($nuevo, $pedido->siguientes(), true)) {
                $actual = mb_strtolower(Pedido::ESTADOS[$pedido->estado]);
                throw ValidationException::withMessages(['estado' => "Un pedido {$actual} no puede pasar a «".Pedido::ESTADOS[$nuevo].'».']);
            }

            if ($nuevo === 'cancelado') {
                $this->liberar($pedido);
            }

            $pedido->estado = $nuevo;
            $pedido->save();

            return $pedido;
        });
    }

    /** Enviar a la papelera: si estaba abierto se cancela y libera lo apartado. Un pedido entregado no se elimina. */
    public function enviarAPapelera(int $id): Pedido
    {
        return DB::transaction(function () use ($id) {
            $pedido = Pedido::lockForUpdate()->findOrFail($id);

            if ($motivo = $pedido->motivoParaNoEliminar()) {
                throw ValidationException::withMessages(['estado' => $motivo]);
            }

            if ($pedido->abierto()) {
                $this->liberar($pedido);
            }

            $pedido->estado = 'cancelado'; // ModelBase lo guarda junto con deleted_by.
            $pedido->delete();

            return $pedido;
        });
    }

    /**
     * Pedidos recibidos que nadie confirmó en el plazo (config tienda.pedido_reserva_horas) se cancelan
     * y devuelven lo apartado. Se llama al hacer un pedido y al abrir el panel de pedidos: sin tareas programadas.
     */
    public function liberarVencidos(): int
    {
        $limite = now()->subHours((int) config('tienda.pedido_reserva_horas'));
        $ids = Pedido::where('estado', 'recibido')->where('created_at', '<', $limite)->pluck('id');

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, $limite) {
                $pedido = Pedido::lockForUpdate()->find($id);
                if (! $pedido || $pedido->estado !== 'recibido' || $pedido->created_at->gte($limite)) {
                    return;
                }

                $this->liberar($pedido);
                $pedido->estado = 'cancelado';
                $pedido->notas = trim(($pedido->notas ? $pedido->notas."\n" : '')
                    .'Cancelado automáticamente: no se confirmó en '.config('tienda.pedido_reserva_horas').' horas.');
                $pedido->save();
            });
        }

        return $ids->count();
    }

    /** Devuelve a cada producto lo que este pedido tenía apartado. Debe llamarse dentro de la transacción. */
    private function liberar(Pedido $pedido): void
    {
        $detalles = $pedido->detalles()->get();
        $productos = Producto::withTrashed()->whereKey($detalles->pluck('producto_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($detalles as $detalle) {
            $this->inventario->liberar($productos[$detalle->producto_id], (float) $detalle->cantidad);
        }
    }
}
