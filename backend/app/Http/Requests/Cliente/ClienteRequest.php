<?php

namespace App\Http\Requests\Cliente;

use App\Http\Requests\Concerns\AvisaPapelera;
use App\Models\Cliente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Crear o editar un cliente. El saldo nunca se recibe.
 * El límite de crédito solo lo asigna el administrador: si lo envía un vendedor, se ignora.
 */
class ClienteRequest extends FormRequest
{
    use AvisaPapelera;

    public function authorize(): bool
    {
        return true;
    }

    /** Id del cliente que se edita: {id} en la API, {cliente} (modelo) en el panel. */
    private function idActual(): ?int
    {
        $valor = $this->route('id') ?? $this->route('cliente');

        return $valor instanceof Cliente ? $valor->id : ($valor ? (int) $valor : null);
    }

    /** Identidad y teléfono se guardan solo con dígitos: 0801-1990-12345 → 0801199012345. */
    protected function prepareForValidation(): void
    {
        foreach (['identidad', 'telefono'] as $campo) {
            if ($this->has($campo)) {
                $digitos = preg_replace('/\D/', '', (string) $this->input($campo));
                $this->merge([$campo => $digitos === '' ? null : $digitos]);
            }
        }
    }

    public function rules(): array
    {
        $parcial = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'nombre' => [$parcial, 'string', 'min:3', 'max:120'],
            // DNI de 13 dígitos o RTN de 14.
            'identidad' => ['nullable', 'regex:/^(\d{13}|\d{14})$/', Rule::unique('clientes', 'identidad')->ignore($this->idActual())],
            'telefono' => ['nullable', 'regex:/^[23789]\d{7}$/'],
            'direccion' => ['nullable', 'string', 'max:200'],
            'limite_credito' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'activo' => ['boolean'],
        ];
    }

    /** Datos listos para guardar, según el rol de quien los envía. */
    public function datos(): array
    {
        $datos = $this->safe()->only(Cliente::CAMPOS);

        if (! $this->user()->tieneRol('admin')) {
            unset($datos['limite_credito']);
        } elseif (array_key_exists('limite_credito', $datos)) {
            $datos['limite_credito'] = (float) ($datos['limite_credito'] ?? 0);
        }

        return $datos;
    }

    public function attributes(): array
    {
        return ['identidad' => 'DNI o RTN', 'telefono' => 'teléfono', 'direccion' => 'dirección', 'limite_credito' => 'límite de crédito'];
    }

    public function messages(): array
    {
        return [
            'identidad.regex' => 'Escriba el DNI (13 dígitos) o el RTN (14 dígitos).',
            'identidad.unique' => 'Ya hay un cliente con ese DNI o RTN.',
            'telefono.regex' => 'Escriba un teléfono de Honduras de 8 dígitos, por ejemplo 9876-5432.',
        ];
    }

    public function after(): array
    {
        return [fn (Validator $v) => $this->avisarPapelera($v, Cliente::class, ['identidad'])];
    }
}
