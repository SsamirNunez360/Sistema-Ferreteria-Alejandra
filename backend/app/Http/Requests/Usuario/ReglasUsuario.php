<?php

namespace App\Http\Requests\Usuario;

use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Reglas comunes de crear y actualizar usuario.
 */
trait ReglasUsuario
{
    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
        }
        if ($this->has('username')) {
            $this->merge(['username' => trim((string) $this->input('username'))]);
        }
    }

    protected function reglasBase(?int $ignorarId = null): array
    {
        return [
            'role_id' => ['integer', Rule::exists('roles', 'id')->whereNull('deleted_at')],
            'name' => ['string', 'min:3', 'max:255'],
            'username' => ['string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($ignorarId)],
            'email' => ['email', 'max:255', Rule::unique('users', 'email')->ignore($ignorarId)],
            'activo' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['password' => 'contraseña', 'role_id' => 'rol', 'username' => 'nombre de usuario'];
    }

    public function messages(): array
    {
        return ['username.regex' => 'El nombre de usuario solo admite letras, números, punto, guion y guion bajo (sin @ ni espacios).'];
    }

    /**
     * Si el valor repetido es de un usuario que está en la papelera, lo dice.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            foreach (['username', 'email'] as $campo) {
                if ($validator->errors()->has($campo)
                    && User::onlyTrashed()->where($campo, $this->input($campo))->exists()) {
                    $validator->errors()->forget($campo);
                    $validator->errors()->add($campo, 'Ya existe un usuario con ese valor en la papelera; restáurelo.');
                }
            }
        }];
    }
}
