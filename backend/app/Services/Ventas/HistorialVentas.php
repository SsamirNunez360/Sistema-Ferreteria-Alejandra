<?php

namespace App\Services\Ventas;

use App\Models\Venta;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HistorialVentas
{
    public function consultar(Request $request, int $porPagina, bool $anuladas = false): LengthAwarePaginator
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:80'],
            'forma_pago' => ['nullable', Rule::in(array_keys(Venta::FORMAS_PAGO))],
            'estado' => ['nullable', Rule::in(array_keys(Venta::ESTADOS))],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        $ventas = Venta::with(['cliente', 'pedido', 'cotizacion']);
        if ($anuladas) {
            $ventas->onlyTrashed()->with('eliminador');
        }

        $fecha = $anuladas ? 'deleted_at' : 'fecha';

        return $ventas
            ->when($filtros['buscar'] ?? null, fn ($q, $texto) => $q->where(fn ($q) => $q
                ->where('numero', 'like', "%{$texto}%")
                ->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', "%{$texto}%"))
                ->orWhereHas('pedido', fn ($p) => $p->where('cliente_nombre', 'like', "%{$texto}%"))
                ->orWhereHas('cotizacion', fn ($c) => $c->where('cliente_nombre', 'like', "%{$texto}%"))))
            ->when($filtros['forma_pago'] ?? null, fn ($q, $forma) => $q->where('forma_pago', $forma))
            ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($filtros['desde'] ?? null, fn ($q, $desde) => $q->whereDate($fecha, '>=', $desde))
            ->when($filtros['hasta'] ?? null, fn ($q, $hasta) => $q->whereDate($fecha, '<=', $hasta))
            ->orderByDesc($fecha)->orderByDesc('id')->paginate($porPagina)->withQueryString();
    }
}
