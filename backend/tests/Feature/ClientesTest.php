<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientesTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_panel_exige_el_dni_o_rtn_sin_guiones_al_crear_y_editar(): void
    {
        $this->seed(RoleSeeder::class);
        $this->actingAs(User::factory()->create([
            'username' => 'admin.prueba',
            'role_id' => Role::where('nombre', Role::ADMIN)->sole()->id,
            'activo' => true,
        ]));

        $crear = route('panel.clientes.create');
        $guardar = route('panel.clientes.store');
        $datos = ['nombre' => 'Cliente de prueba', 'activo' => true];
        $dni = '0801199012345';
        $rtn = '08011990123456';

        $this->get($crear)->assertOk()->assertSee('placeholder="'.$dni.'"', false);
        $this->from($crear)->post($guardar, $datos + ['identidad' => '0801-1990-12345'])
            ->assertRedirect($crear)->assertSessionHasErrors('identidad');
        $this->assertDatabaseCount('clientes', 0);

        $this->post($guardar, $datos + ['identidad' => $dni])->assertSessionHasNoErrors();
        $cliente = Cliente::where('identidad', $dni)->sole();
        $editar = route('panel.clientes.edit', $cliente);
        $actualizar = route('panel.clientes.update', $cliente);
        $this->get($editar)->assertOk()->assertSee('value="'.$dni.'"', false);

        $this->from($editar)->put($actualizar, $datos + ['identidad' => '0801-1990-123456'])
            ->assertRedirect($editar)->assertSessionHasErrors('identidad');
        $this->assertSame($dni, $cliente->fresh()->identidad);

        $this->put($actualizar, $datos + ['identidad' => $rtn])
            ->assertRedirect(route('panel.clientes.show', $cliente))->assertSessionHasNoErrors();
        $this->assertSame($rtn, $cliente->fresh()->identidad);
    }
}
