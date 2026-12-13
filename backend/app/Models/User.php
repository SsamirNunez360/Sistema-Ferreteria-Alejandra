<?php

namespace App\Models;

use App\Models\Concerns\Filtrable;
use App\Models\Concerns\RegistraBitacora;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['role_id', 'name', 'username', 'email', 'password', 'activo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Filtrable, HasApiTokens, HasFactory, Notifiable, RegistraBitacora, SoftDeletes;

    protected $attributes = ['activo' => true];

    protected array $buscables = ['name', 'username', 'email'];

    protected array $ordenables = ['name', 'username', 'email', 'created_at'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * El correo siempre se guarda en minúsculas para que el login no
     * dependa de cómo se escriba.
     */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $valor) => mb_strtolower(trim($valor)));
    }

    public function tieneRol(string ...$roles): bool
    {
        return in_array($this->role?->nombre, $roles, true);
    }

    public function etiquetaBitacora(): string
    {
        return "Usuario {$this->username}";
    }

    /**
     * La papelera no restaura un usuario cuyo rol está eliminado.
     */
    public function motivoParaNoRestaurar(): ?string
    {
        $rol = Role::withTrashed()->find($this->role_id);

        return $rol?->trashed() ? 'Primero restaure el rol de este usuario.' : null;
    }
}
