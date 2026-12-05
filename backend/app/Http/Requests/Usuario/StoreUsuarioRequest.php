<?php

namespace App\Http\Requests\Usuario;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreUsuarioRequest extends FormRequest
{
    use ReglasUsuario;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $reglas = $this->reglasBase();

        foreach (['role_id', 'name', 'username', 'email'] as $campo) {
            array_unshift($reglas[$campo], 'required');
        }

        $reglas['password'] = ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()];

        return $reglas;
    }
}
