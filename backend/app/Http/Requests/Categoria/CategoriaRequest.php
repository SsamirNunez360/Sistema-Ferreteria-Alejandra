<?php

namespace App\Http\Requests\Categoria;

use App\Http\Requests\Concerns\AvisaPapelera;
use App\Models\Categoria;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Crear y editar categoría (mismas reglas; al editar, "nombre" puede repetirse consigo misma).
 */
class CategoriaRequest extends FormRequest
{
    use AvisaPapelera;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $valor = $this->route('id') ?? $this->route('categoria');
        $id = $valor instanceof Categoria ? $valor->id : ($valor ? (int) $valor : null);
        $requerido = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'nombre' => [$requerido, 'string', 'min:3', 'max:60', Rule::unique('categorias', 'nombre')->ignore($id)],
            'orden' => ['sometimes', 'integer', 'min:0', 'max:999'],
            'visible' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [fn (Validator $v) => $this->avisarPapelera($v, Categoria::class, ['nombre'])];
    }
}
