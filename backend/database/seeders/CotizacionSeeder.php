<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Producto;
use App\Models\User;
use App\Support\Isv;
use Illuminate\Database\Seeder;

/**
 * Cotizaciones de demostración (es_demo = true): clientes inventados, precios actuales.
 * Una ya vencida para mostrar el cambio de estado. Si ya existen, no se duplican.
 */
class CotizacionSeeder extends Seeder
{
    public function run(): void
    {
        if (Cotizacion::withTrashed()->where('es_demo', true)->exists()) {
            return;
        }

        $actor = UserSeeder::actor();
        $vendedor = User::where('username', 'vendedor')->value('id') ?? $actor;

        // [cliente, hace cuántos días, vigencia, descuento, notas, [código => cantidad], responsable]
        $cotizaciones = [
            ['Constructora El Roble', 2, 15, 150, 'Materiales para cimentación de casa de 6 x 8 m.', ['CON-001' => 40, 'CON-002' => 60, 'CON-003' => 350, 'CON-005' => 10], $actor],
            ['Juan Antonio Pérez', 1, 15, 0, null, ['CON-006' => 12, 'CON-012' => 4, 'HER-001' => 1], $vendedor],
            ['Escuela Rural Mixta de Orocuina', 5, 30, 200, 'Pintura del edificio escolar. Entrega en tienda.', ['PIN-002' => 8, 'PIN-001' => 3, 'PIN-004' => 4, 'PIN-003' => 6, 'PIN-010' => 6], $actor],
            ['María Elena Rodríguez', 0, 7, 0, null, ['PLO-001' => 6, 'PLO-002' => 10, 'PLO-006' => 4, 'PLO-003' => 1, 'PLO-005' => 3], $vendedor],
            ['Finca La Esperanza', 25, 15, 100, 'Cercado de potrero.', ['AGR-001' => 4, 'AGR-005' => 10, 'AGR-003' => 1], $vendedor],
        ];

        $precios = Producto::pluck('precio', 'codigo');
        $ids = Producto::pluck('id', 'codigo');
        $clientes = Cliente::pluck('id', 'nombre'); // Si el cliente está registrado, la cotización queda ligada a él.

        foreach ($cotizaciones as [$cliente, $dias, $vigencia, $descuento, $notas, $lineas, $responsable]) {
            $detalles = collect($lineas)->map(fn ($cantidad, $codigo) => [
                'producto_id' => $ids[$codigo],
                'cantidad' => $cantidad,
                'precio_unitario' => $precios[$codigo],
                'subtotal' => round($cantidad * $precios[$codigo], 2),
            ])->values();
            $subtotal = round($detalles->sum('subtotal'), 2);

            $cotizacion = new Cotizacion;
            $cotizacion->fecha = today()->subDays($dias);
            $cotizacion->cliente_id = $clientes[$cliente] ?? null;
            $cotizacion->cliente_nombre = $cotizacion->cliente_id ? null : $cliente;
            $cotizacion->vigencia_dias = $vigencia;
            $cotizacion->vence_el = $cotizacion->fecha->copy()->addDays($vigencia);
            $cotizacion->subtotal = $subtotal;
            $cotizacion->descuento = $descuento;
            $cotizacion->total = $subtotal - $descuento;
            $cotizacion->forceFill(Isv::desglosar($subtotal - $descuento));
            $cotizacion->estado = 'vigente';
            $cotizacion->notas = $notas;
            $cotizacion->es_demo = true;
            $cotizacion->created_by = $responsable;
            $cotizacion->save();
            $cotizacion->numero = 'C-'.str_pad((string) $cotizacion->id, 6, '0', STR_PAD_LEFT);
            $cotizacion->saveQuietly();
            $cotizacion->detalles()->createMany($detalles->all());
        }

        Cotizacion::marcarVencidas();
    }
}
