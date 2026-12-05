<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Usuarios de demostración. La contraseña sale de SEED_PASSWORD en el .env;
 * si está vacía se usa una de ejemplo y se avisa en consola.
 */
class UserSeeder extends Seeder
{
    /** Id del administrador demo: responsable (created_by) de los datos iniciales. */
    public static function actor(): int
    {
        return User::where('username', 'admin')->value('id');
    }

    public function run(): void
    {
        $password = env('SEED_PASSWORD') ?: 'Ferreteria2026*';

        if (! env('SEED_PASSWORD')) {
            $this->command?->warn('SEED_PASSWORD vacío: se usó la contraseña de ejemplo Ferreteria2026*');
        }

        $usuarios = [
            ['admin', 'Administrador (demo)', Role::ADMIN],
            // Segundo administrador para probar la auditoría con dos usuarios (crea A, edita B).
            ['encargado', 'Encargado de tienda (demo)', Role::ADMIN],
            ['vendedor', 'Vendedor de mostrador (demo)', Role::VENDEDOR],
            ['vendedor2', 'Segundo vendedor (demo)', Role::VENDEDOR],
        ];

        foreach ($usuarios as [$username, $nombre, $rol]) {
            User::updateOrCreate(['username' => $username], [
                'role_id' => Role::where('nombre', $rol)->value('id'),
                'name' => $nombre,
                'email' => "{$username}@ferreteria.test",
                'password' => $password,
                'activo' => true,
            ]);
        }
    }
}
