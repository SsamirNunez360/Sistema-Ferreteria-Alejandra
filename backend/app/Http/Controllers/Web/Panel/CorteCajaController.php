<?php

namespace App\Http\Controllers\Web\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Caja\CorteCajaRequest;
use App\Services\Caja\CortesCaja;
use App\Services\Caja\HistorialCortes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CorteCajaController extends Controller
{
    public function index(Request $request, HistorialCortes $historial, CortesCaja $caja): View
    {
        $cortes = $historial->consultar($request, $this->porPagina($request));
        if ($request->ajax()) {
            return view('panel.caja._tabla', compact('cortes'));
        }

        $resumen = $caja->resumen($request->user());

        return view('panel.caja.index', compact('cortes', 'resumen'));
    }

    public function store(CorteCajaRequest $request, CortesCaja $caja): RedirectResponse
    {
        $corte = $caja->cerrar($request->user(), (float) $request->validated('efectivo_contado'), $request->validated('nota'));

        return to_route('panel.cortes-caja.show', $corte)->with('estado', 'Se registró el corte de caja.');
    }

    public function show(Request $request, HistorialCortes $historial, int $id): View
    {
        $corte = $historial->buscar($request->user(), $id);

        return view('panel.caja.show', compact('corte'));
    }
}
