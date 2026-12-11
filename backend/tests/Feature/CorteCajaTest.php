<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\CorteCaja;
use App\Models\Producto;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CorteCajaTest extends TestCase
{
    use RefreshDatabase;

    private User $vendedor;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(today()->setTime(16, 0));
        $rol = Role::create(['nombre' => Role::VENDEDOR, 'descripcion' => 'Vendedor']);
        $this->vendedor = User::factory()->create(['role_id' => $rol->id, 'username' => 'caja']);
        $categoria = new Categoria;
        $categoria->forceFill(['nombre' => 'Herramientas', 'slug' => 'herramientas'])->save();
        $this->producto = new Producto;
        $this->producto->forceFill([
            'categoria_id' => $categoria->id, 'codigo' => 'P-01', 'nombre' => 'Martillo',
            'slug' => 'martillo', 'unidad' => 'unidad', 'precio' => 115, 'existencia' => 10,
        ])->save();
    }

    public function test_el_corte_suma_solo_el_efectivo_y_los_abonos_del_vendedor(): void
    {
        $this->getJson('/api/cortes-caja/resumen')->assertUnauthorized();
        Sanctum::actingAs($this->vendedor);
        $this->postJson('/api/ventas', $this->venta())->assertCreated();

        $cliente = new Cliente;
        $cliente->forceFill(['nombre' => 'Cliente de crédito', 'limite_credito' => 500, 'activo' => true])->save();
        $this->postJson('/api/ventas', array_replace($this->venta(), [
            'forma_pago' => 'credito', 'cliente_id' => $cliente->id,
        ]))->assertCreated();
        $this->postJson("/api/clientes/{$cliente->id}/abonos", ['monto' => 25])->assertSuccessful();

        Sanctum::actingAs($this->otroVendedor());
        $this->postJson('/api/ventas', $this->venta())->assertCreated();
        Sanctum::actingAs($this->vendedor);
        $this->getJson('/api/cortes-caja/resumen')->assertOk()
            ->assertJsonPath('data.ventas_contado', 115)
            ->assertJsonPath('data.ventas_credito', 115)
            ->assertJsonPath('data.abonos', 25)
            ->assertJsonPath('data.efectivo_esperado', 140);

        $this->postJson('/api/cortes-caja', ['efectivo_contado' => 130])
            ->assertUnprocessable()->assertJsonValidationErrors('nota');
        $this->postJson('/api/cortes-caja', ['efectivo_contado' => 130, 'nota' => 'Diferencia al contar', 'efectivo_esperado' => 130])
            ->assertCreated()->assertJsonPath('data.resultado', 'faltante')
            ->assertJsonPath('data.efectivo_esperado', '140.00')->assertJsonPath('data.diferencia', '-10.00');
        $this->postJson('/api/cortes-caja', ['efectivo_contado' => 140])
            ->assertUnprocessable()->assertJsonValidationErrors('fecha');
        $this->assertDatabaseCount('cortes_caja', 1);
        $this->assertDatabaseHas('bitacoras', ['modelo' => 'cortes_caja', 'accion' => 'crear', 'user_id' => $this->vendedor->id]);
    }

    public function test_ventas_del_mismo_segundo_posteriores_al_corte_pasan_al_dia_siguiente(): void
    {
        Sanctum::actingAs($this->vendedor);
        $this->postJson('/api/ventas', $this->venta())->assertCreated();
        $this->postJson('/api/cortes-caja', ['efectivo_contado' => 115])->assertCreated();
        $this->postJson('/api/ventas', $this->venta())->assertCreated();
        $this->getJson('/api/cortes-caja/resumen')->assertOk()
            ->assertJsonPath('data.cerrado', true)->assertJsonPath('data.efectivo_esperado', 115);

        $this->travel(1)->day();
        $this->getJson('/api/cortes-caja/resumen')->assertOk()
            ->assertJsonPath('data.cerrado', false)->assertJsonPath('data.efectivo_esperado', 115);
        $this->postJson('/api/cortes-caja', ['efectivo_contado' => 115])->assertCreated()
            ->assertJsonPath('data.resultado', 'cuadrado');
        $this->getJson('/api/cortes-caja/resumen')->assertOk()->assertJsonPath('data.efectivo_esperado', 0);
    }

    public function test_el_panel_muestra_el_corte_y_limita_la_consulta_al_vendedor_o_admin(): void
    {
        $this->actingAs($this->vendedor)->get(route('panel.cortes-caja.index'))
            ->assertOk()->assertSee('Registrar corte');
        $this->post(route('panel.cortes-caja.store'), ['efectivo_contado' => 10, 'nota' => 'Fondo adicional'])
            ->assertRedirect();
        $corte = CorteCaja::sole();
        $url = route('panel.cortes-caja.show', $corte);
        $this->get($url)->assertOk()->assertSee('Sobrante')->assertSee('Fondo adicional');
        $this->get(route('panel.cortes-caja.index'))->assertOk()->assertSee('Ya registró');
        $this->get(route('panel.cortes-caja.index', ['buscar' => 'Fondo', 'resultado' => 'sobrante']), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk()->assertSee('Sobrante')->assertDontSee('Mi caja');

        $otro = $this->otroVendedor();
        $this->actingAs($otro)->get($url)->assertNotFound();
        Sanctum::actingAs($otro);
        $this->getJson('/api/cortes-caja')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/cortes-caja/{$corte->id}")->assertNotFound();

        $rol = Role::create(['nombre' => Role::ADMIN, 'descripcion' => 'Administrador']);
        $admin = User::factory()->create(['role_id' => $rol->id, 'username' => 'administracion']);
        Sanctum::actingAs($admin);
        $this->getJson('/api/cortes-caja?resultado=sobrante&per_page=1')->assertOk()
            ->assertJsonPath('data.0.id', $corte->id);
        $this->getJson("/api/cortes-caja/{$corte->id}")->assertOk()
            ->assertJsonPath('data.created_by', $this->vendedor->id);
    }

    private function otroVendedor(): User
    {
        return User::factory()->create(['role_id' => $this->vendedor->role_id, 'username' => 'otra-caja']);
    }

    private function venta(): array
    {
        return [
            'forma_pago' => 'contado',
            'efectivo_recibido' => 200,
            'productos' => [['producto_id' => $this->producto->id, 'cantidad' => 1]],
        ];
    }
}
