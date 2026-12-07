<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Sin eventos de modelo: la carga inicial no se registra en la bitácora.
     */
    use WithoutModelEvents;

    /**
     * Orden de carga: primero los catálogos y después lo que depende de ellos.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            CategoriaSeeder::class,
            ProductoSeeder::class,
            ClienteSeeder::class,
            CotizacionSeeder::class,
            PedidoSeeder::class,
        ]);
    }
}
