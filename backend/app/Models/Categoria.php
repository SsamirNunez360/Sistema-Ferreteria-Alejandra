<?php

namespace App\Models;

use App\Models\Concerns\Filtrable;
use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Lista de apoyo para clasificar los productos (no es un módulo).
 */
class Categoria extends ModelBase
{
    use Filtrable, RegistraBitacora;

    protected $table = 'categorias';

    protected array $buscables = ['nombre'];

    protected array $ordenables = ['nombre', 'orden', 'created_at'];

    protected function casts(): array
    {
        return ['visible' => 'boolean', 'es_demo' => 'boolean'];
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }

    public function siguienteCodigoProducto(): string
    {
        $prefijo = match ($this->slug) {
            'herramientas' => 'HER',
            'construccion' => 'CON',
            'electrico' => 'ELE',
            'plomeria' => 'PLO',
            'pinturas' => 'PIN',
            'agro-y-campo' => 'AGR',
            'ferreteria-general' => 'FER',
            'seguridad' => 'SEG',
            default => 'CAT'.$this->id,
        };

        // El código sigue ocupado aunque se mueva el producto a otra categoría o a la papelera.
        $ultimo = 0;
        foreach (Producto::withTrashed()->whereLike('codigo', $prefijo.'-%')->pluck('codigo') as $codigo) {
            $numero = substr($codigo, strlen($prefijo) + 1);
            if (ctype_digit($numero)) {
                $ultimo = max($ultimo, (int) $numero);
            }
        }

        return $prefijo.'-'.str_pad((string) ($ultimo + 1), 3, '0', STR_PAD_LEFT);
    }

    /** No se envía a la papelera si tiene productos activos (409). */
    public function motivoParaNoEliminar(): ?string
    {
        $total = $this->productos()->count();

        return $total ? "Tiene {$total} producto(s). Cámbielos de categoría antes de eliminarla." : null;
    }

    public function guardarDatos(array $datos): self
    {
        foreach (['nombre', 'orden', 'visible'] as $campo) {
            if (array_key_exists($campo, $datos)) {
                $this->{$campo} = $datos[$campo];
            }
        }
        $this->slug = Str::slug($this->nombre);
        $this->save();

        return $this;
    }

    public function etiquetaBitacora(): string
    {
        return "Categoría {$this->nombre}";
    }
}
