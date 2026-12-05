<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * "login" acepta el nombre de usuario o el correo.
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'login' => 'usuario o correo',
            'password' => 'contraseña',
        ];
    }

    /**
     * Columna por la que se busca: email si es un correo válido, si no username.
     */
    public function campo(): string
    {
        return filter_var($this->input('login'), FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
    }

    public function valor(): string
    {
        $login = trim((string) $this->input('login'));

        return $this->campo() === 'email' ? mb_strtolower($login) : $login;
    }
}
