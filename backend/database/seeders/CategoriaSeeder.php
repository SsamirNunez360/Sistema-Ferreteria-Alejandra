<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Categorías de demostración (es_demo = true) desde data/categorias.csv.
 */
class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        $actor = UserSeeder::actor();

        foreach (LectorCsv::filas(__DIR__.'/data/categorias.csv') as $fila) {
            $categoria = Categoria::withTrashed()->firstOrNew(['slug' => Str::slug($fila['nombre'])]);
            $categoria->nombre = $fila['nombre'];
            $categoria->orden = (int) $fila['orden'];
            $categoria->visible = true;
            $categoria->es_demo = true;
            $categoria->created_by ??= $actor;
            $categoria->save();
        }
    }
}
