<?php

namespace App\Http\Requests\Caja;

use Illuminate\Foundation\Http\FormRequest;

class CorteCajaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'efectivo_contado' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'nota' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return ['efectivo_contado' => 'efectivo contado'];
    }
}
