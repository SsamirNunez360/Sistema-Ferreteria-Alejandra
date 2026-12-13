<?php

namespace App\Http\Controllers\Web\Panel;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Inicio del panel. El resumen del día (ventas, existencia baja y saldos)
 * se agrega cuando existan los módulos de los que depende.
 */
class PanelController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless($request->user()->activo, 403);

        return view('panel.inicio', [
            'usuario' => $request->user()->load('role'),
            'pedidosNuevos' => Pedido::where('estado', 'recibido')->count(),
        ]);
    }
}
