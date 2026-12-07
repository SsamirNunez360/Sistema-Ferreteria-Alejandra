<?php

namespace App\Http\Requests\Pedido;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Datos de quien hace un pedido en línea. En la tienda los productos salen del carrito (sesión);
 * en la API llegan en productos: [{producto_id, cantidad}]. El precio nunca se recibe.
 */
class PedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Acepta el teléfono con guion o espacios: 9999-9999. */
    protected function prepareForValidation(): void
    {
        $this->merge(['cliente_telefono' => preg_replace('/\D/', '', (string) $this->input('cliente_telefono'))]);
    }

    public function rules(): array
    {
        $api = $this->is('api/*');

        return [
            'cliente_nombre' => ['required', 'string', 'min:3', 'max:120'],
            // Honduras: 8 dígitos; fijos empiezan con 2, celulares con 3, 7, 8 o 9.
            'cliente_telefono' => ['required', 'regex:/^[23789]\d{7}$/'],
            'notas' => ['nullable', 'string', 'max:500'],
            'productos' => [$api ? 'required' : 'prohibited', 'array', 'min:1', 'max:30'],
            'productos.*.producto_id' => ['required', 'integer', 'distinct'],
            'productos.*.cantidad' => ['required', 'numeric', 'min:0.01', 'max:999'],
        ];
    }

    /** producto_id => cantidad, para el servicio Pedidos. */
    public function lineas(): array
    {
        return collect($this->validated('productos', []))->mapWithKeys(fn ($l) => [(int) $l['producto_id'] => (float) $l['cantidad']])->all();
    }

    public function attributes(): array
    {
        return ['cliente_nombre' => 'nombre', 'cliente_telefono' => 'teléfono', 'notas' => 'indicaciones', 'productos.*.cantidad' => 'cantidad'];
    }

    public function messages(): array
    {
        return [
            'cliente_telefono.regex' => 'Escriba un teléfono de Honduras de 8 dígitos, por ejemplo 9876-5432.',
            'productos.*.producto_id.distinct' => 'Un producto está repetido; ajuste la cantidad en una sola línea.',
        ];
    }
}
