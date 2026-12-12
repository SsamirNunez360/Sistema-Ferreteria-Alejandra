<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductosTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_panel_asigna_el_siguiente_codigo_por_categoria_al_guardar(): void
    {
        $rol = Role::create(['nombre' => Role::ADMIN, 'descripcion' => 'Administrador de pruebas']);
        $admin = User::factory()->create(['role_id' => $rol->id, 'username' => 'inventario']);
        $construccion = (new Categoria)->guardarDatos(['nombre' => 'Construcción']);
        $herramientas = (new Categoria)->guardarDatos(['nombre' => 'Herramientas']);
        $datos = ['categoria_id' => $construccion->id, 'nombre' => 'Producto de prueba', 'unidad' => 'unidad', 'precio' => 50];

        Sanctum::actingAs($admin);
        $this->postJson('/api/productos', $datos)->assertUnprocessable()->assertJsonValidationErrors('codigo');
        $id = $this->postJson('/api/productos', $datos + ['codigo' => 'CON-999'])
            ->assertCreated()->assertJsonPath('data.codigo', 'CON-999')->json('data.id');
        Producto::findOrFail($id)->delete();

        $this->actingAs($admin, 'web');
        $siguiente = route('panel.productos.siguiente-codigo', $construccion);
        $this->get(route('panel.productos.create'))->assertOk()
            ->assertSee('data-codigo-url="'.route('panel.productos.siguiente-codigo', $construccion, absolute: false).'"', false);
        $this->getJson($siguiente)->assertOk()->assertJsonPath('codigo', 'CON-1000');
        $this->getJson(route('panel.productos.siguiente-codigo', $herramientas))->assertOk()->assertJsonPath('codigo', 'HER-001');

        $guardar = route('panel.productos.store');
        $this->post($guardar, $datos + ['codigo' => 'CON-1000'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post($guardar, $datos + ['codigo' => 'CON-1000'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('productos', ['categoria_id' => $construccion->id, 'codigo' => 'CON-1000']);
        $this->assertDatabaseHas('productos', ['categoria_id' => $construccion->id, 'codigo' => 'CON-1001']);
        $this->getJson($siguiente)->assertJsonPath('codigo', 'CON-1002');
    }
}
