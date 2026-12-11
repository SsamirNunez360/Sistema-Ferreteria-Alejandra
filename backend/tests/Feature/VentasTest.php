<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Producto;
use App\Models\Role;
use App\Models\User;
use App\Models\Venta;
use App\Services\Cotizaciones\Cotizaciones;
use App\Services\Pedidos\Pedidos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VentasTest extends TestCase
{
    use RefreshDatabase;

    private User $vendedor;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $rol = Role::create(['nombre' => Role::VENDEDOR, 'descripcion' => 'Vendedor de pruebas']);
        $this->vendedor = User::factory()->create(['role_id' => $rol->id, 'username' => 'caja']);
        $categoria = new Categoria;
        $categoria->forceFill(['nombre' => 'Herramientas', 'slug' => 'herramientas', 'visible' => true])->save();
        $this->producto = new Producto;
        $this->producto->forceFill([
            'categoria_id' => $categoria->id, 'codigo' => 'P-01', 'nombre' => 'Martillo',
            'slug' => 'martillo', 'unidad' => 'unidad', 'precio' => 115, 'existencia' => 3,
        ])->save();
    }

    public function test_el_cobro_de_mostrador_genera_venta_kardex_y_comprobante(): void
    {
        $this->actingAs($this->vendedor)->get(route('panel.ventas.create'))
            ->assertOk()->assertSee('Nueva venta')->assertSee('Martillo');

        $this->post(route('panel.ventas.store'), $this->datosVenta())->assertRedirect();
        $venta = Venta::sole();

        $this->assertSame('230.00', $venta->total);
        $this->assertSame('30.00', $venta->isv);
        $this->assertSame('20.00', $venta->cambio);
        $this->assertSame('1.00', $this->producto->fresh()->existencia);
        $this->assertSame($this->vendedor->id, $venta->created_by);
        $this->assertDatabaseHas('movimientos_inventario', ['tipo' => 'venta', 'cantidad' => -2, 'origen_id' => $venta->id]);
        $this->get(route('panel.ventas.index'))->assertOk()->assertSee($venta->numero);
        $this->get(route('panel.ventas.show', $venta))->assertOk()->assertSee('Martillo');
        $this->get(route('panel.ventas.imprimir', $venta))->assertOk()->assertSee('Comprobante de venta');
    }

    public function test_sanctum_protege_el_cobro_y_el_stock_reservado(): void
    {
        $this->postJson('/api/ventas', $this->datosVenta())->assertUnauthorized();
        $this->autorizarApi();

        app(Pedidos::class)->crear(['cliente_nombre' => 'Ana', 'cliente_telefono' => '99999999'], [$this->producto->id => 2]);
        $this->postJson('/api/ventas', $this->datosVenta())->assertUnprocessable()->assertJsonValidationErrors('productos');

        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseCount('movimientos_inventario', 0);
        $this->assertSame('3.00', $this->producto->fresh()->existencia);
        $this->assertSame('2.00', $this->producto->fresh()->existencia_reservada);
    }

    public function test_entregar_pedido_libera_la_reserva_y_usa_el_precio_del_pedido_una_vez(): void
    {
        $pedidos = app(Pedidos::class);
        $pedido = $pedidos->crear(['cliente_nombre' => 'Ana', 'cliente_telefono' => '99999999'], [$this->producto->id => 2]);
        $pedidos->cambiarEstado($pedido, 'confirmado');
        $pedidos->cambiarEstado($pedido, 'listo');
        $this->producto->precio = 150;
        $this->producto->save();
        $this->autorizarApi();
        $datos = ['pedido_id' => $pedido->id, 'forma_pago' => 'contado', 'efectivo_recibido' => 250];

        $this->postJson('/api/ventas', $datos)->assertCreated()
            ->assertJsonPath('data.total', '230.00')->assertJsonPath('data.cliente_nombre', 'Ana');
        $this->postJson('/api/ventas', $datos)->assertUnprocessable()->assertJsonValidationErrors('pedido_id');
        $this->assertSame('entregado', $pedido->fresh()->estado);
        $this->assertSame('1.00', $this->producto->fresh()->existencia);
        $this->assertSame('0.00', $this->producto->fresh()->existencia_reservada);
        $this->assertDatabaseCount('ventas', 1);
    }

    public function test_cobrar_cotizacion_al_credito_respeta_el_limite_y_el_importe_cotizado(): void
    {
        $cliente = new Cliente;
        $cliente->forceFill(['nombre' => 'Cliente de crédito', 'limite_credito' => 200, 'activo' => true])->save();
        $cotizacion = app(Cotizaciones::class)->guardar(new Cotizacion, [
            'cliente_id' => $cliente->id, 'vigencia_dias' => 15, 'descuento' => 15,
            'productos' => $this->datosVenta()['productos'],
        ]);
        $this->autorizarApi();
        $datos = ['cotizacion_id' => $cotizacion->id, 'forma_pago' => 'credito'];

        $this->postJson('/api/ventas', $datos)->assertUnprocessable()->assertJsonValidationErrors('cliente_id');
        $this->assertSame('vigente', $cotizacion->fresh()->estado);
        $this->assertSame('0.00', $cliente->fresh()->saldo);
        $this->assertSame('3.00', $this->producto->fresh()->existencia);

        $cliente->limite_credito = 300;
        $cliente->save();
        $this->producto->precio = 150;
        $this->producto->save();

        $ventaId = $this->postJson('/api/ventas', $datos)->assertCreated()
            ->assertJsonPath('data.total', '215.00')->assertJsonPath('data.estado', 'pendiente')->json('data.id');
        $this->getJson("/api/ventas/{$ventaId}")->assertOk()->assertJsonPath('data.productos.0.precio_unitario', '115.00');
        $this->getJson('/api/ventas?buscar=crédito&forma_pago=credito')->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame('215.00', $cliente->fresh()->saldo);
        $this->assertSame('aceptada', $cotizacion->fresh()->estado);
    }

    private function autorizarApi(): void
    {
        $this->withToken($this->vendedor->createToken('pruebas')->plainTextToken);
    }

    private function datosVenta(): array
    {
        return [
            'forma_pago' => 'contado', 'efectivo_recibido' => 250,
            'productos' => [['producto_id' => $this->producto->id, 'cantidad' => 2]],
        ];
    }
}
