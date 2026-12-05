<?php

namespace App\Http\Requests\Usuario;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdateUsuarioRequest extends FormRequest
{
    use ReglasUsuario;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Todos los campos son opcionales: solo se cambia lo que se envía.
     * La contraseña solo se cambia si viene.
     */
    public function rules(): array
    {
        $reglas = $this->reglasBase((int) $this->route('id'));

        foreach ($reglas as $campo => $lista) {
            array_unshift($reglas[$campo], 'sometimes');
        }

        $reglas['password'] = ['sometimes', 'nullable', 'string', 'confirmed', Password::min(8)->letters()->numbers()];

        return $reglas;
    }
}
