<?php

namespace App\Http\Requests\Cotizacion;

use App\Models\Cotizacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Crear o editar una cotización. El precio no se recibe: sale del producto (servicio Cotizaciones).
 * productos: [{producto_id, cantidad}, …] — de 1 a 50 líneas.
 */
class CotizacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Descarta líneas vacías que el panel pueda enviar. */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('productos'))) {
            $this->merge(['productos' => array_values(array_filter($this->input('productos'), fn ($l) => is_array($l) && filled($l['producto_id'] ?? null)))]);
        }
        if ($this->input('cliente_id') === '') {
            $this->merge(['cliente_id' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'cliente_id' => ['nullable', 'integer', Rule::exists('clientes', 'id')->whereNull('deleted_at')],
            'cliente_nombre' => ['required_without:cliente_id', 'nullable', 'string', 'min:3', 'max:120'],
            'vigencia_dias' => ['required', 'integer', Rule::in(Cotizacion::VIGENCIAS)],
            'descuento' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'notas' => ['nullable', 'string', 'max:500'],
            'productos' => ['required', 'array', 'min:1', 'max:50'],
            'productos.*.producto_id' => ['required', 'integer', 'distinct', Rule::exists('productos', 'id')->whereNull('deleted_at')],
            'productos.*.cantidad' => ['required', 'numeric', 'min:0.01', 'max:99999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'cliente_nombre' => 'nombre del cliente', 'vigencia_dias' => 'vigencia', 'descuento' => 'descuento',
            'productos' => 'productos', 'productos.*.producto_id' => 'producto', 'productos.*.cantidad' => 'cantidad',
        ];
    }

    public function messages(): array
    {
        return [
            'cliente_nombre.required_without' => 'Escriba el nombre del cliente o elija uno registrado.',
            'productos.required' => 'Agregue al menos un producto a la cotización.',
            'productos.min' => 'Agregue al menos un producto a la cotización.',
            'productos.*.producto_id.distinct' => 'Un producto está repetido; ajuste la cantidad en una sola línea.',
            'vigencia_dias.in' => 'La vigencia debe ser de 7, 15 o 30 días.',
        ];
    }
}
