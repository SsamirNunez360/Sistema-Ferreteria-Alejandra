<?php

namespace App\Services\Caja;

use App\Models\CorteCaja;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HistorialCortes
{
    public function consultar(Request $request, int $porPagina): LengthAwarePaginator
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:80'],
            'resultado' => ['nullable', Rule::in(array_keys(CorteCaja::RESULTADOS))],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        return CorteCaja::visiblePara($request->user())->with('creador')
            ->when($filtros['buscar'] ?? null, fn ($q, $texto) => $q->where(fn ($q) => $q
                ->where('nota', 'like', "%{$texto}%")
                ->orWhereHas('creador', fn ($u) => $u->where('name', 'like', "%{$texto}%")
                    ->orWhere('username', 'like', "%{$texto}%"))))
            ->when($filtros['resultado'] ?? null, fn ($q, $resultado) => $q->where('resultado', $resultado))
            ->when($filtros['desde'] ?? null, fn ($q, $desde) => $q->whereDate('fecha', '>=', $desde))
            ->when($filtros['hasta'] ?? null, fn ($q, $hasta) => $q->whereDate('fecha', '<=', $hasta))
            ->latest('fecha')->latest('id')->paginate($porPagina)->withQueryString();
    }

    public function buscar(User $usuario, int $id): CorteCaja
    {
        return CorteCaja::visiblePara($usuario)->with('creador')->findOrFail($id);
    }
}
