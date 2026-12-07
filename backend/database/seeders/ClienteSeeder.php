<?php

namespace Database\Seeders;

use App\Models\Cliente;
use Illuminate\Database\Seeder;

/**
 * Clientes de demostración (es_demo = true). Nombres, DNI y teléfonos inventados.
 * El saldo empieza en cero: lo cambian las ventas al crédito y los abonos. Si ya existen, no se duplican.
 */
class ClienteSeeder extends Seeder
{
    public function run(): void
    {
        if (Cliente::withTrashed()->where('es_demo', true)->exists()) {
            return;
        }

        $actor = UserSeeder::actor();

        // [nombre, DNI o RTN, teléfono, dirección, límite de crédito]
        $clientes = [
            ['Constructora El Roble', '08019015123456', '22345678', 'Barrio El Centro, Choluteca', 50000],
            ['Juan Antonio Pérez', '0610198500123', '98761234', 'Barrio San Antonio, Orocuina', 5000],
            ['Escuela Rural Mixta de Orocuina', null, '27801122', 'Orocuina, Choluteca', 0],
            ['María Elena Rodríguez', '0610199200456', '33445566', 'Barrio El Centro, Orocuina', 3000],
            ['Finca La Esperanza', '06109014567890', '99887766', 'Aldea San José, Orocuina', 20000],
            ['Pedro Martínez Osorio', '0610197800789', '87654321', 'Aldea El Tablón, Orocuina', 0],
            ['Ana Lucía Zelaya', '0601199500111', '31234567', 'Colonia Las Palmas, Choluteca', 2500],
            ['Taller El Progreso', null, '88112233', 'Salida a San Marcos, Orocuina', 8000],
        ];

        foreach ($clientes as [$nombre, $identidad, $telefono, $direccion, $limite]) {
            $cliente = new Cliente;
            $cliente->forceFill([
                'nombre' => $nombre, 'identidad' => $identidad, 'telefono' => $telefono, 'direccion' => $direccion,
                'limite_credito' => $limite, 'activo' => true, 'es_demo' => true, 'created_by' => $actor,
            ])->save();
        }
    }
}
