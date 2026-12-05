<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            Role::ADMIN => 'Administrador: productos, inventario, clientes, usuarios, corte de caja de todos y papelera',
            Role::VENDEDOR => 'Vendedor: cobra en el POS, atiende pedidos, hace cotizaciones y registra abonos',
        ];

        foreach ($roles as $nombre => $descripcion) {
            Role::updateOrCreate(['nombre' => $nombre], ['descripcion' => $descripcion]);
        }
    }
}
