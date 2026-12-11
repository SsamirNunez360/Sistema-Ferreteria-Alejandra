<?php

namespace App\Services\Cotizaciones;

use App\Models\Cotizacion;
use App\Models\Producto;
use App\Support\Isv;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de negocio de las cotizaciones. El precio de cada línea es el precio del producto
 * en ese momento (no lo envía el cliente) y los totales se calculan aquí, nunca en el navegador.
 * Los precios ya incluyen el ISV: el total se desglosa en importe gravado + ISV.
 */
class Cotizaciones
{
    /**
     * Crea o actualiza una cotización con sus líneas en una sola transacción.
     *
     * @param  array{cliente_id?: int|null, cliente_nombre?: string|null, vigencia_dias: int, descuento?: float|string|null, notas?: string|null, productos: array<int, array{producto_id: int, cantidad: float|string}>}  $datos
     */
    public function guardar(Cotizacion $cotizacion, array $datos): Cotizacion
    {
        return DB::transaction(function () use ($cotizacion, $datos) {
            if ($cotizacion->exists) {
                $cotizacion = Cotizacion::lockForUpdate()->findOrFail($cotizacion->id);
                if (! $cotizacion->editable() || $cotizacion->vence_el->lt(today())) {
                    throw ValidationException::withMessages(['estado' => 'Solo se puede editar una cotización vigente.']);
                }
            }
            $lineas = $this->lineas($datos['productos']);
            $subtotal = round(array_sum(array_column($lineas, 'subtotal')), 2);
            $descuento = round((float) ($datos['descuento'] ?? 0), 2);

            if ($descuento > $subtotal) {
                throw ValidationException::withMessages(['descuento' => 'El descuento no puede ser mayor que el subtotal (L '.number_format($subtotal, 2).').']);
            }

            $fecha = $cotizacion->fecha ?? today();
            $cotizacion->fecha = $fecha;
            $cotizacion->cliente_id = $datos['cliente_id'] ?? null;
            $cotizacion->cliente_nombre = $cotizacion->cliente_id ? null : trim($datos['cliente_nombre'] ?? '');
            $cotizacion->vigencia_dias = (int) $datos['vigencia_dias'];
            $cotizacion->vence_el = $fecha->copy()->addDays($cotizacion->vigencia_dias);
            $cotizacion->subtotal = $subtotal;
            $cotizacion->descuento = $descuento;
            $cotizacion->total = round($subtotal - $descuento, 2);
            $cotizacion->forceFill(Isv::desglosar((float) $cotizacion->total)); // Precios con ISV incluido: solo se desglosa.
            $cotizacion->notas = $datos['notas'] ?? null;
            $cotizacion->estado = 'vigente';
            $cotizacion->save();

            // Número legible a partir del id: C-000001.
            if (! $cotizacion->numero) {
                $cotizacion->numero = 'C-'.str_pad((string) $cotizacion->id, 6, '0', STR_PAD_LEFT);
                $cotizacion->saveQuietly();
            }

            $cotizacion->detalles()->delete();
            $cotizacion->detalles()->createMany($lineas);

            return $cotizacion->load('detalles.producto');
        });
    }

    /** Une líneas repetidas del mismo producto y toma el precio vigente de cada uno. */
    private function lineas(array $productos): array
    {
        $cantidades = [];
        foreach ($productos as $linea) {
            $id = (int) $linea['producto_id'];
            $cantidades[$id] = ($cantidades[$id] ?? 0) + (float) $linea['cantidad'];
        }

        $precios = Producto::whereKey(array_keys($cantidades))->pluck('precio', 'id');

        return collect($cantidades)->map(fn ($cantidad, $id) => [
            'producto_id' => $id,
            'cantidad' => round($cantidad, 2),
            'precio_unitario' => (float) $precios[$id],
            'subtotal' => round($cantidad * (float) $precios[$id], 2),
        ])->values()->all();
    }
}
