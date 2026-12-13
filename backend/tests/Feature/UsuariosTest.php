<?php

namespace Tests\Feature;

use App\Models\Bitacora;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsuariosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_solo_un_administrador_activo_puede_registrar_personal(): void
    {
        $crear = route('panel.usuarios.create');
        $guardar = route('panel.usuarios.store');
        $this->get($crear)->assertRedirect(route('login'));
        $this->post($guardar)->assertRedirect(route('login'));

        $this->actingAs($this->personal(Role::VENDEDOR))->get($crear)->assertForbidden();
        $this->get(route('panel.usuarios.index'))->assertForbidden();
        $this->post($guardar)->assertForbidden();

        $this->actingAs($this->personal(Role::ADMIN, activo: false))->post($guardar)->assertForbidden();
        $this->assertDatabaseCount('users', 2);
    }

    public function test_administrador_registra_una_cuenta_que_puede_iniciar_sesion(): void
    {
        $admin = $this->personal(Role::ADMIN);
        $rol = Role::where('nombre', Role::VENDEDOR)->sole();
        $datos = [
            'name' => 'Personal Nuevo',
            'username' => 'personal.nuevo',
            'email' => 'PERSONAL.NUEVO@example.test',
            'role_id' => $rol->id,
            'password' => 'EjemploPrueba123',
            'password_confirmation' => 'EjemploPrueba123',
        ];

        $crear = route('panel.usuarios.create');
        $guardar = route('panel.usuarios.store');
        $this->actingAs($admin)->get($crear)->assertOk()->assertSee('Nuevo usuario');
        $this->from($crear)->post($guardar, array_replace($datos, ['password_confirmation' => 'diferente']))
            ->assertRedirect($crear)->assertSessionHasErrors('password');
        $this->assertArrayNotHasKey('password', session()->getOldInput());
        $this->assertArrayNotHasKey('password_confirmation', session()->getOldInput());

        $this->post($guardar, $datos)->assertRedirect(route('panel.usuarios.index'));
        $usuario = User::where('username', $datos['username'])->sole();
        $this->assertTrue($usuario->activo);
        $this->assertSame('personal.nuevo@example.test', $usuario->email);
        $this->assertSame($rol->id, $usuario->role_id);
        $this->assertTrue(Hash::check($datos['password'], $usuario->password));
        $bitacora = Bitacora::where('modelo', 'users')->where('modelo_id', $usuario->id)->where('accion', 'crear')->sole();
        $this->assertSame($admin->id, $bitacora->user_id);
        $this->assertArrayNotHasKey('password', $bitacora->despues);

        $this->get(route('panel.usuarios.index'))->assertOk()->assertSee($usuario->email);
        $this->post(route('logout'))->assertRedirect(route('inicio'));
        $this->post(route('login.store'), ['login' => $usuario->email, 'password' => $datos['password']])
            ->assertRedirect(route('panel.inicio'));
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_administrador_edita_personal_y_la_contrasena_es_opcional(): void
    {
        $admin = $this->personal(Role::ADMIN);
        $vendedor = $this->personal(Role::VENDEDOR);
        $editar = route('panel.usuarios.edit', $vendedor);
        $guardar = route('panel.usuarios.update', $vendedor);
        $anterior = $vendedor->password;
        $datos = ['name' => 'Nombre actualizado', 'username' => $vendedor->username, 'email' => $vendedor->email];

        $this->get($editar)->assertRedirect(route('login'));
        $this->actingAs($vendedor)->get($editar)->assertForbidden();
        $this->put($guardar, $datos)->assertForbidden();

        $this->actingAs($admin)->get(route('panel.usuarios.index'))->assertOk()->assertSee($editar);
        $this->get($editar)->assertOk()->assertSee('Editar usuario')->assertSee($vendedor->name)->assertDontSee($anterior);
        $this->from($editar)->put($guardar, array_replace($datos, ['email' => $admin->email]))->assertSessionHasErrors('email');
        $this->from($editar)->put($guardar, $datos + ['password_confirmation' => 'Contraseña123'])->assertSessionHasErrors('password');
        $this->put($guardar, $datos + ['password' => ''])->assertRedirect(route('panel.usuarios.index'));
        $this->assertSame($datos['name'], $vendedor->fresh()->name);
        $this->assertSame($anterior, $vendedor->fresh()->password);

        $vendedor->createToken('prueba');
        $this->put($guardar, $datos + ['password' => 'EjemploCambio123', 'password_confirmation' => 'EjemploCambio123'])
            ->assertRedirect(route('panel.usuarios.index'));
        $this->assertTrue(Hash::check('EjemploCambio123', $vendedor->fresh()->password));
        $this->assertSame(0, $vendedor->tokens()->count());
    }

    public function test_edicion_protege_la_cuenta_propia_y_bloquea_el_acceso_de_usuarios_inactivos(): void
    {
        $admin = $this->personal(Role::ADMIN);
        $vendedor = $this->personal(Role::VENDEDOR);
        $vendedor->createToken('prueba');
        $propia = route('panel.usuarios.update', $admin);
        $editar = route('panel.usuarios.edit', $admin);
        $guardar = route('panel.usuarios.update', $vendedor);

        $this->actingAs($admin)->from($editar)->put($propia, ['activo' => '0'])->assertSessionHasErrors('activo');
        $this->from($editar)->put($propia, ['role_id' => $vendedor->role_id])->assertSessionHasErrors('role_id');
        $this->put($guardar, ['activo' => '0'])->assertRedirect(route('panel.usuarios.index'));
        $this->assertFalse($vendedor->fresh()->activo);
        $this->assertSame(0, $vendedor->tokens()->count());

        $this->actingAs($vendedor->fresh())->get(route('panel.inicio'))->assertForbidden();
        $this->get(route('panel.ventas.index'))->assertForbidden();

        $this->actingAs($admin)->put($guardar, ['activo' => '1', 'role_id' => $admin->role_id])->assertRedirect();
        $this->assertTrue($vendedor->fresh()->activo);
        $this->assertSame($admin->role_id, $vendedor->fresh()->role_id);
    }

    private function personal(string $rol, bool $activo = true): User
    {
        return User::factory()->create([
            'role_id' => Role::where('nombre', $rol)->sole()->id,
            'username' => $activo ? $rol : 'inactivo',
            'activo' => $activo,
        ]);
    }
}
