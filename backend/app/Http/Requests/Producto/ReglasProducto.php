<?php

namespace App\Http\Requests\Producto;

use App\Http\Requests\Concerns\AvisaPapelera;
use App\Models\Producto;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ReglasProducto
{
    use AvisaPapelera;

    /** Id del producto que se edita: {id} en la API, {producto} (modelo) en el panel. */
    protected function idActual(): ?int
    {
        $valor = $this->route('id') ?? $this->route('producto');

        return $valor instanceof Producto ? $valor->id : ($valor ? (int) $valor : null);
    }

    protected function prepareForValidation(): void
    {
        foreach (['codigo', 'codigo_barras'] as $campo) {
            if ($this->filled($campo)) {
                $this->merge([$campo => mb_strtoupper(trim((string) $this->input($campo)))]);
            }
        }
    }

    protected function reglasBase(): array
    {
        return [
            'categoria_id' => ['integer', Rule::exists('categorias', 'id')->whereNull('deleted_at')],
            'codigo' => ['string', 'max:20', 'regex:/^[A-Z0-9\-]+$/', Rule::unique('productos', 'codigo')->ignore($this->idActual())],
            'codigo_barras' => ['nullable', 'string', 'max:20', 'regex:/^[0-9A-Z]+$/', Rule::unique('productos', 'codigo_barras')->ignore($this->idActual())],
            'nombre' => ['string', 'min:3', 'max:120'],
            'marca' => ['nullable', 'string', 'max:60'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'unidad' => ['string', Rule::in(array_keys(Producto::UNIDADES))],
            'precio' => ['numeric', 'min:0.01', 'max:99999999'],
            'existencia_minima' => ['numeric', 'min:0', 'max:99999999'],
            'publicado' => ['boolean'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'quitar_foto' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'categoria_id' => 'categoría', 'codigo' => 'código', 'codigo_barras' => 'código de barras',
            'descripcion' => 'descripción', 'existencia_minima' => 'existencia mínima',
            'existencia_inicial' => 'existencia inicial', 'foto' => 'foto',
        ];
    }

    public function messages(): array
    {
        return [
            'codigo.regex' => 'El código solo admite letras, números y guiones (por ejemplo TOR-001).',
            'codigo_barras.regex' => 'El código de barras solo admite letras y números.',
            'foto.max' => 'La foto no debe pesar más de 2 MB.',
        ];
    }

    public function after(): array
    {
        return [fn (Validator $v) => $this->avisarPapelera($v, Producto::class, ['codigo', 'codigo_barras'])];
    }
}
