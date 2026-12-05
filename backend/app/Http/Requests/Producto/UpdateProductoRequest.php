<?php

namespace App\Http\Requests\Producto;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductoRequest extends FormRequest
{
    use ReglasProducto;

    public function authorize(): bool
    {
        return true;
    }

    /** Solo se cambia lo que se envía. La existencia no se edita aquí: se usa una entrada o un ajuste. */
    public function rules(): array
    {
        $reglas = $this->reglasBase();

        foreach ($reglas as $campo => $lista) {
            array_unshift($reglas[$campo], 'sometimes');
        }

        return $reglas;
    }
}
