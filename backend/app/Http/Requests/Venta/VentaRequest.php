<?php

namespace App\Http\Requests\Venta;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VentaRequest extends FormRequest
{
    public function rules(): array
    {
        $directa = ! $this->filled('pedido_id') && ! $this->filled('cotizacion_id');
        $importe = ['numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'];

        return [
            'pedido_id' => ['nullable', 'integer', 'min:1', 'prohibits:cotizacion_id'],
            'cotizacion_id' => ['nullable', 'integer', 'min:1'],
            'cliente_id' => ['nullable', 'integer', 'min:1'],
            'forma_pago' => ['required', Rule::in(['contado', 'credito'])],
            'efectivo_recibido' => ['required_if:forma_pago,contado', 'nullable', ...$importe],
            'descuento' => [$directa ? 'nullable' : 'prohibited', ...$importe],
            'productos' => [$directa ? 'required' : 'prohibited', 'array', 'min:1', 'max:50'],
            'productos.*' => ['array:producto_id,cantidad'],
            'productos.*.producto_id' => ['required', 'integer', 'min:1', 'distinct'],
            'productos.*.cantidad' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
        ];
    }

    public function attributes(): array
    {
        return [
            'pedido_id' => 'pedido', 'cotizacion_id' => 'cotización', 'cliente_id' => 'cliente',
            'forma_pago' => 'forma de pago', 'efectivo_recibido' => 'efectivo recibido',
            'productos.*.producto_id' => 'producto', 'productos.*.cantidad' => 'cantidad',
        ];
    }
}
