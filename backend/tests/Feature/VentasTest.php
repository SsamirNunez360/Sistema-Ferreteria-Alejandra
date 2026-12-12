<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Producto;
use App\Models\Role;
use App\Models\User;
use App\Models\Venta;
use App\Services\Clientes\Abonos;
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
        $rutaPdf = route('panel.ventas.pdf', $venta);
        $this->get(route('panel.ventas.show', $venta))->assertOk()
            ->assertSee('Martillo')->assertSee($rutaPdf);
        $this->get(route('panel.ventas.imprimir', $venta))->assertOk()->assertSee('Comprobante de venta');
        $respuestaPdf = $this->get($rutaPdf)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload("Comprobante-{$venta->numero}.pdf");
        $this->assertStringStartsWith('%PDF-', $respuestaPdf->getContent());

        $this->post(route('logout'))->assertRedirect();
        $this->get($rutaPdf)->assertRedirect(route('login'));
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

    public function test_solo_administracion_anula_y_restaura_con_existencia_disponible(): void
    {
        $this->actingAs($this->vendedor)->post(route('panel.ventas.store'), $this->datosVenta())->assertRedirect();
        $venta = Venta::sole();
        $this->deleteJson("/api/ventas/{$venta->id}")->assertForbidden();

        $admin = $this->administrador();
        $this->actingAs($admin, 'web')->delete(route('panel.ventas.destroy', $venta))
            ->assertRedirect(route('panel.ventas.papelera'));
        $this->get(route('panel.ventas.papelera', ['buscar' => $venta->numero]))->assertOk()->assertSee($venta->numero);
        $this->get(route('panel.ventas.show', $venta))->assertNotFound();
        $this->assertDatabaseHas('ventas', ['id' => $venta->id, 'deleted_by' => $admin->id]);
        $this->assertDatabaseHas('movimientos_inventario', ['tipo' => 'anulacion_venta', 'cantidad' => 2, 'origen_id' => $venta->id]);
        $this->assertSame('3.00', $this->producto->fresh()->existencia);

        $pedidos = app(Pedidos::class);
        $pedido = $pedidos->crear(['cliente_nombre' => 'Ana', 'cliente_telefono' => '99999999'], [$this->producto->id => 2]);
        $ruta = route('panel.ventas.restaurar', $venta->id);
        $this->from(route('panel.ventas.papelera'))->post($ruta)->assertSessionHasErrors('productos');
        $this->assertSoftDeleted('ventas', ['id' => $venta->id]);
        $this->assertDatabaseCount('movimientos_inventario', 2);

        $pedidos->cambiarEstado($pedido, 'cancelado');
        $this->post($ruta)->assertRedirect(route('panel.ventas.show', $venta));
        $this->post($ruta)->assertNotFound();
        $this->assertSame('1.00', $this->producto->fresh()->existencia);
        $this->assertDatabaseHas('ventas', ['id' => $venta->id, 'deleted_at' => null, 'deleted_by' => null, 'updated_by' => $admin->id]);
    }

    public function test_anulacion_al_credito_conserva_abonos_y_restaurar_valida_el_saldo(): void
    {
        $cliente = new Cliente;
        $cliente->forceFill(['nombre' => 'Cliente de crédito', 'limite_credito' => 300, 'activo' => true])->save();
        $this->actingAs($this->administrador(), 'web');
        $datos = $this->datosVenta();
        $datos['forma_pago'] = 'credito';
        $datos['cliente_id'] = $cliente->id;

        $id = $this->postJson('/api/ventas', $datos)->assertCreated()->json('data.id');
        app(Abonos::class)->abonarCuenta($cliente, 50);
        $this->deleteJson("/api/ventas/{$id}")->assertNoContent();
        $this->getJson('/api/ventas/papelera?forma_pago=credito')->assertOk()
            ->assertJsonPath('data.0.id', $id)->assertJsonPath('data.0.pagado', '50.00')
            ->assertJsonStructure(['data' => [['anulada_en', 'anulada_por']]]);
        $this->assertSame('0.00', $cliente->fresh()->saldo);
        $this->assertDatabaseCount('abonos', 1);

        $cliente->refresh()->limite_credito = 100;
        $cliente->save();
        $this->postJson("/api/ventas/{$id}/restaurar")->assertUnprocessable()->assertJsonValidationErrors('cliente');
        $this->assertSame('3.00', $this->producto->fresh()->existencia);

        $cliente->limite_credito = 200;
        $cliente->save();
        $this->postJson("/api/ventas/{$id}/restaurar")->assertOk()->assertJsonPath('data.pagado', '50.00');
        $this->assertSame('180.00', $cliente->fresh()->saldo);
    }

    private function administrador(): User
    {
        $rol = Role::create(['nombre' => Role::ADMIN, 'descripcion' => 'Administrador de pruebas']);

        return User::factory()->create(['role_id' => $rol->id, 'username' => 'admin-pruebas']);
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
