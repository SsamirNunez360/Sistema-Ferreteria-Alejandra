<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Support\FotosDemo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Productos de demostración (es_demo = true) desde data/productos.csv. No son el inventario
 * ni los precios reales de la ferretería. La existencia entra al kárdex como "Existencia inicial".
 * Las fotos salen de database/seeders/fotos/ (ver config/fotos_demo.php).
 */
class ProductoSeeder extends Seeder
{
    public function run(): void
    {
        $actor = UserSeeder::actor();
        $categorias = Categoria::pluck('id', 'nombre');

        foreach (LectorCsv::filas(__DIR__.'/data/productos.csv') as $fila) {
            // Si ya existe y es de demostración, solo se actualizan los datos de catálogo
            // (nombre, marca, descripción...). La existencia y el kárdex no se tocan.
            $existente = Producto::withTrashed()->where('codigo', $fila['codigo'])->first();
            if ($existente) {
                if ($existente->es_demo) {
                    $this->datosDeCatalogo($existente, $fila, $categorias)->saveQuietly();
                    FotosDemo::asignar($existente);
                }

                continue;
            }

            $producto = $this->datosDeCatalogo(new Producto, $fila, $categorias);
            $producto->codigo = $fila['codigo'];
            $producto->existencia = $fila['existencia'];
            $producto->existencia_minima = $fila['minima'];
            $producto->publicado = true;
            $producto->es_demo = true;
            $producto->created_by = $actor;
            $producto->save();
            FotosDemo::asignar($producto); // Foto de demostración si ya se descargó (tienda:fotos-demo).

            if ((float) $fila['existencia'] > 0) {
                $movimiento = new MovimientoInventario;
                $movimiento->producto_id = $producto->id;
                $movimiento->tipo = 'entrada';
                $movimiento->cantidad = $fila['existencia'];
                $movimiento->existencia_anterior = 0;
                $movimiento->existencia_resultante = $fila['existencia'];
                $movimiento->motivo = 'Existencia inicial (demostración)';
                $movimiento->created_by = $actor;
                $movimiento->save();
            }
        }
    }

    private function datosDeCatalogo(Producto $producto, array $fila, $categorias): Producto
    {
        $producto->categoria_id = $categorias[$fila['categoria']];
        $producto->nombre = $fila['nombre'];
        $producto->slug = Str::slug("{$fila['nombre']} {$fila['codigo']}");
        $producto->marca = $fila['marca'] ?: null;
        $producto->descripcion = $fila['descripcion'] ?: null;
        $producto->unidad = $fila['unidad'];
        $producto->precio = $fila['precio'];

        return $producto;
    }
}
