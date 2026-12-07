<?php

namespace App\Support;

use App\Models\Producto;
use Illuminate\Support\Collection;

/**
 * Carrito del visitante, guardado en la sesión: [producto_id => cantidad].
 * No aparta nada: la existencia se verifica y se aparta al enviar el pedido.
 */
class Carrito
{
    private const CLAVE = 'carrito';

    public const MAX_PRODUCTOS = 30;

    /** @return array<int, float> */
    public function lineas(): array
    {
        $lineas = session(self::CLAVE, []);

        return is_array($lineas) ? $lineas : [];
    }

    public function cantidad(int $productoId): float
    {
        return (float) ($this->lineas()[$productoId] ?? 0);
    }

    public function poner(int $productoId, float $cantidad): void
    {
        $lineas = $this->lineas();
        $lineas[$productoId] = round($cantidad, 2);
        session([self::CLAVE => $lineas]);
    }

    public function quitar(int $productoId): void
    {
        $lineas = $this->lineas();
        unset($lineas[$productoId]);
        session([self::CLAVE => $lineas]);
    }

    public function vaciar(): void
    {
        session()->forget(self::CLAVE);
    }

    public function totalProductos(): int
    {
        return count($this->lineas());
    }

    /**
     * Productos del carrito con precio y disponible de este momento.
     * Los que ya no están a la venta se quitan solos.
     *
     * @return Collection<int, array{producto: Producto, cantidad: float, subtotal: float, alcanza: bool}>
     */
    public function detalle(): Collection
    {
        $lineas = $this->lineas();
        $productos = Producto::enTienda()->with('categoria')->whereKey(array_keys($lineas))->get()->keyBy('id');

        foreach (array_diff(array_keys($lineas), $productos->keys()->all()) as $id) {
            $this->quitar($id);
        }

        return $productos->map(fn (Producto $p) => [
            'producto' => $p,
            'cantidad' => $lineas[$p->id],
            'subtotal' => round($lineas[$p->id] * (float) $p->precio, 2),
            'alcanza' => $lineas[$p->id] <= $p->disponible(),
        ])->sortBy(fn ($l) => $l['producto']->nombre)->values();
    }
}
