<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Búsqueda y orden reutilizables para los listados paginados.
 * El modelo declara:
 *   protected array $buscables = ['nombre', 'codigo'];
 *   protected array $ordenables = ['nombre', 'created_at'];
 * Uso: Modelo::query()->filtrar($request)->paginate(...)
 *   ?buscar=texto  busca en los campos buscables
 *   ?orden=-nombre ordena por nombre descendente (sin "-" es ascendente)
 */
trait Filtrable
{
    public function scopeFiltrar(Builder $query, Request $request): Builder
    {
        return $query->buscar($request->query('buscar'))->ordenar($request->query('orden'));
    }

    public function scopeBuscar(Builder $query, ?string $texto): Builder
    {
        $texto = trim((string) $texto);

        if ($texto === '' || empty($this->buscables)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($texto) {
            foreach ($this->buscables as $campo) {
                $q->orWhere($this->qualifyColumn($campo), 'like', "%{$texto}%");
            }
        });
    }

    public function scopeOrdenar(Builder $query, ?string $orden): Builder
    {
        $orden = (string) $orden;
        $campo = ltrim($orden, '-');

        if (! in_array($campo, $this->ordenables ?? [], true)) {
            return $query->orderByDesc($this->qualifyColumn('id'));
        }

        return $query->orderBy($this->qualifyColumn($campo), str_starts_with($orden, '-') ? 'desc' : 'asc');
    }
}
