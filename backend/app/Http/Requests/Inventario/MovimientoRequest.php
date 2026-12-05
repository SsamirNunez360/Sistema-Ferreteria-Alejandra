<?php

namespace App\Http\Requests\Inventario;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Entrada de mercadería o ajuste de existencia.
 * - entrada: cantidad positiva.
 * - ajuste: cantidad con signo (en la API) o positiva con "sentido" sumar/restar (en el panel); motivo obligatorio.
 */
class MovimientoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('sentido') === 'restar' && is_numeric($this->input('cantidad'))) {
            $this->merge(['cantidad' => -abs((float) $this->input('cantidad'))]);
        }
    }

    public function rules(): array
    {
        $entrada = $this->input('tipo') === 'entrada';

        return [
            'producto_id' => ['required', 'integer', Rule::exists('productos', 'id')->whereNull('deleted_at')],
            'tipo' => ['required', Rule::in(['entrada', 'ajuste'])],
            'cantidad' => ['required', 'numeric', 'not_in:0', $entrada ? 'min:0.01' : 'min:-99999999', 'max:99999999'],
            'motivo' => [$entrada ? 'nullable' : 'required', 'string', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return ['producto_id' => 'producto', 'cantidad' => 'cantidad', 'motivo' => 'motivo'];
    }

    public function messages(): array
    {
        return [
            'cantidad.not_in' => 'La cantidad no puede ser cero.',
            'motivo.required' => 'Indique el motivo del ajuste (daño, pérdida, conteo físico…).',
        ];
    }
}
