<?php

namespace App\Models;

use App\Models\Concerns\Filtrable;
use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Módulo 1 · Productos e inventario.
 * existencia y existencia_reservada no se editan aquí: solo cambian con
 * movimientos (App\Services\Inventario\Inventario), que escriben el kárdex.
 */
class Producto extends ModelBase
{
    use Filtrable, RegistraBitacora;

    public const UNIDADES = [
        'unidad' => 'Unidad', 'metro' => 'Metro', 'libra' => 'Libra', 'galon' => 'Galón',
        'bolsa' => 'Bolsa', 'caja' => 'Caja', 'rollo' => 'Rollo', 'par' => 'Par',
    ];

    /** Unidades que se venden fraccionadas (2.5 metros, 1.5 libras). Las demás, solo enteras. */
    public const UNIDADES_FRACCIONABLES = ['metro', 'libra'];

    public const ESTADOS = ['disponible' => 'Disponible', 'bajo' => 'Últimas unidades', 'agotado' => 'Agotado'];

    /** Campos de negocio que se guardan desde la API y el panel. */
    public const CAMPOS = ['categoria_id', 'codigo', 'codigo_barras', 'nombre', 'marca', 'descripcion', 'unidad', 'precio', 'existencia_minima', 'publicado'];

    protected array $buscables = ['codigo', 'codigo_barras', 'nombre', 'marca'];

    protected array $ordenables = ['codigo', 'nombre', 'precio', 'existencia', 'created_at'];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2', 'existencia' => 'decimal:2', 'existencia_reservada' => 'decimal:2',
            'existencia_minima' => 'decimal:2', 'publicado' => 'boolean', 'es_demo' => 'boolean',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class)->withTrashed();
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class)->latest('id');
    }

    /** Lo que se puede vender o pedir: existencia menos lo apartado por pedidos. */
    public function disponible(): float
    {
        return max(0, round((float) $this->existencia - (float) $this->existencia_reservada, 2));
    }

    public function admiteDecimales(): bool
    {
        return in_array($this->unidad, self::UNIDADES_FRACCIONABLES, true);
    }

    public function estadoExistencia(): string
    {
        $disponible = $this->disponible();

        return match (true) {
            $disponible <= 0 => 'agotado',
            $disponible <= (float) $this->existencia_minima => 'bajo',
            default => 'disponible',
        };
    }

    /** Filtro ?existencia=disponible|bajo|agotado, calculado en SQL para que funcione con la paginación. */
    public function scopeConExistencia(Builder $query, ?string $estado): Builder
    {
        $disponible = '(existencia - existencia_reservada)';

        return match ($estado) {
            'agotado' => $query->whereRaw("{$disponible} <= 0"),
            'bajo' => $query->whereRaw("{$disponible} > 0 and {$disponible} <= existencia_minima"),
            'disponible' => $query->whereRaw("{$disponible} > existencia_minima"),
            default => $query,
        };
    }

    /** Lo que ve el público: publicado y de una categoría visible. */
    public function scopeEnTienda(Builder $query): Builder
    {
        return $query->where('publicado', true)->whereHas('categoria', fn ($c) => $c->where('visible', true));
    }

    public function fotoUrl(): ?string
    {
        return $this->foto ? asset('storage/'.$this->foto) : null;
    }

    /** No se envía a la papelera si hay existencia apartada por pedidos abiertos (409). */
    public function motivoParaNoEliminar(): ?string
    {
        return (float) $this->existencia_reservada > 0
            ? 'Tiene existencia apartada por pedidos en línea. Entregue o cancele esos pedidos antes de eliminarlo.'
            : null;
    }

    public function motivoParaNoRestaurar(): ?string
    {
        return Categoria::withTrashed()->find($this->categoria_id)?->trashed()
            ? 'Primero restaure la categoría de este producto.' : null;
    }

    public function etiquetaBitacora(): string
    {
        return "Producto {$this->codigo} {$this->nombre}";
    }

    /** Asigna los datos validados, la URL pública (slug) y la foto (disco public/productos). */
    public function guardarDatos(array $datos, ?UploadedFile $foto = null, bool $quitarFoto = false): self
    {
        foreach (self::CAMPOS as $campo) {
            if (array_key_exists($campo, $datos)) {
                $this->{$campo} = $datos[$campo];
            }
        }
        $this->slug = Str::slug("{$this->nombre} {$this->codigo}");

        if ($foto || $quitarFoto) {
            $anterior = $this->foto;
            $this->foto = $foto?->store('productos', 'public');
            $anterior && Storage::disk('public')->delete($anterior);
        }

        $this->save();

        return $this;
    }
}
