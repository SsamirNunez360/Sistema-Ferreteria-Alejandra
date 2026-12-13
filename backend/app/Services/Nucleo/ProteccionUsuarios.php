<?php

namespace App\Services\Nucleo;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Evita dejar el sitio sin administrador o que alguien se bloquee a sí mismo.
 */
class ProteccionUsuarios
{
    public function actualizar(User $actor, int $id, array $datos): User
    {
        return DB::transaction(function () use ($actor, $id, $datos) {
            $this->bloquearCambiosDePersonal($actor);
            $usuario = User::lockForUpdate()->findOrFail($id);
            $this->validarCambio($actor, $usuario, $datos);

            $usuario->fill(Arr::except($datos, ['password']));
            if (! empty($datos['password'])) {
                $usuario->password = $datos['password'];
            }
            if (! empty($datos['password']) || ($usuario->isDirty('activo') && ! $usuario->activo)) {
                $usuario->setRememberToken(Str::random(60));
                $usuario->tokens()->delete();
            }
            $usuario->save();

            return $usuario;
        });
    }

    public function eliminar(User $actor, int $id): void
    {
        DB::transaction(function () use ($actor, $id) {
            $this->bloquearCambiosDePersonal($actor);
            $usuario = User::lockForUpdate()->findOrFail($id);
            $this->validarEliminacion($actor, $usuario);
            $usuario->tokens()->delete();
            $usuario->delete();
        });
    }

    /** Evita que dos cambios simultáneos se aprueben contando al mismo administrador. */
    private function bloquearCambiosDePersonal(User $actor): void
    {
        $rol = Role::where('nombre', Role::ADMIN)->lockForUpdate()->firstOrFail();
        $actual = User::find($actor->id);
        abort_unless($actual?->activo && (int) $actual->role_id === (int) $rol->id, 403);
    }

    private function validarCambio(User $actor, User $usuario, array $datos): void
    {
        $esElMismo = $actor->is($usuario);

        if ($esElMismo && array_key_exists('activo', $datos) && ! $datos['activo']) {
            $this->fallar('activo', 'No puede desactivar su propia cuenta.');
        }

        if ($esElMismo && isset($datos['role_id']) && (int) $datos['role_id'] !== (int) $usuario->role_id) {
            $this->fallar('role_id', 'No puede cambiar su propio rol.');
        }

        $dejaDeSerAdmin = (isset($datos['role_id']) && (int) $datos['role_id'] !== $this->idRolAdmin())
            || (array_key_exists('activo', $datos) && ! $datos['activo']);

        if ($dejaDeSerAdmin && $this->esUltimoAdmin($usuario)) {
            $this->fallar('role_id', 'Debe quedar al menos un administrador activo.');
        }
    }

    private function validarEliminacion(User $actor, User $usuario): void
    {
        if ($actor->is($usuario)) {
            $this->fallar('id', 'No puede eliminar su propia cuenta.');
        }

        if ($this->esUltimoAdmin($usuario)) {
            $this->fallar('id', 'Debe quedar al menos un administrador activo.');
        }
    }

    private function esUltimoAdmin(User $usuario): bool
    {
        if ((int) $usuario->role_id !== $this->idRolAdmin() || ! $usuario->activo) {
            return false;
        }

        return User::where('role_id', $this->idRolAdmin())->where('activo', true)->count() <= 1;
    }

    private function idRolAdmin(): int
    {
        return (int) Role::where('nombre', Role::ADMIN)->value('id');
    }

    private function fallar(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }
}
