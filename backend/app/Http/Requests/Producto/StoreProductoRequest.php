<?php

namespace App\Http\Requests\Producto;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductoRequest extends FormRequest
{
    use ReglasProducto;

    public function authorize(): bool
    {
        return true;
    }

    /** Al crear se puede indicar la existencia inicial: entra al kárdex como primera entrada. */
    public function rules(): array
    {
        $reglas = $this->reglasBase();

        foreach (['categoria_id', 'codigo', 'nombre', 'unidad', 'precio'] as $campo) {
            array_unshift($reglas[$campo], 'required');
        }
        if ($this->routeIs('panel.productos.store')) {
            unset($reglas['codigo']);
        }
        $reglas['existencia_inicial'] = ['nullable', 'numeric', 'min:0', 'max:99999999'];

        return $reglas;
    }
}
