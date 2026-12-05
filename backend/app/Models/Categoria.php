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
