<?php

namespace App\Http\Requests\Usuario;

use App\Models\User;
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
        $usuario = $this->route('usuario');
        $reglas = $this->reglasBase($usuario instanceof User ? $usuario->id : (int) $this->route('id'));

        foreach ($reglas as $campo => $lista) {
            array_unshift($reglas[$campo], 'sometimes');
        }

        $reglas['password'] = ['sometimes', 'nullable', 'string', 'confirmed', Password::min(8)->letters()->numbers()];
        if ($usuario instanceof User && $this->filled('password_confirmation')) {
            $reglas['password'][0] = 'required';
        }

        return $reglas;
    }
}
