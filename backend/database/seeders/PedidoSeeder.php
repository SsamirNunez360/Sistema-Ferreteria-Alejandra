<?php

namespace Database\Seeders;

use App\Models\Pedido;
use App\Models\Producto;
use App\Services\Pedidos\Pedidos;
use Illuminate\Database\Seeder;

/**
 * Pedidos en línea de demostración (es_demo = true), hechos con el mismo servicio que usa la tienda:
 * los abiertos apartan existencia de verdad. Uno de cada estado. Si ya existen, no se duplican.
 */
class PedidoSeeder extends Seeder
{
    public function run(Pedidos $pedidos): void
    {
        if (Pedido::withTrashed()->where('es_demo', true)->exists()) {
            return;
        }

        $ids = Producto::pluck('id', 'codigo');

        // [nombre, teléfono, indicaciones, [código => cantidad], estados por los que pasa, hace cuántas horas]
        $demo = [
            ['Carlos Alberto Mejía', '98765432', 'Paso a recoger mañana temprano.', ['HER-001' => 1, 'FER-001' => 2], [], 2],
            ['Rosa Amelia Cáceres', '33214567', null, ['PIN-001' => 2, 'PIN-004' => 2], ['confirmado'], 6],
            ['Taller El Progreso', '88112233', 'Facturar a nombre del taller.', ['ELE-001' => 25, 'ELE-003' => 4, 'SEG-001' => 2], ['confirmado', 'listo'], 20],
            ['José Luis Andino', '97001122', null, ['AGR-001' => 2], ['cancelado'], 30],
        ];

        foreach ($demo as [$nombre, $telefono, $notas, $lineas, $estados, $horas]) {
            $pedido = $pedidos->crear(
                ['cliente_nombre' => $nombre, 'cliente_telefono' => $telefono, 'notas' => $notas],
                collect($lineas)->mapWithKeys(fn ($cantidad, $codigo) => [$ids[$codigo] => $cantidad])->all(),
            );

            foreach ($estados as $estado) {
                $pedidos->cambiarEstado($pedido, $estado);
            }

            Pedido::whereKey($pedido->id)->update(['es_demo' => true, 'created_at' => now()->subHours($horas)]);
        }
    }
}
