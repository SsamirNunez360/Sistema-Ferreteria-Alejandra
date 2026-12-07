<?php

namespace App\Http\Controllers\Web\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cotizacion\CotizacionRequest;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Producto;
use App\Services\Cotizaciones\Cotizaciones;
use Illuminate\Http\RedirectResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Módulo 2 · Cotizaciones (panel Blade). Administrador y vendedor cotizan;
 * la papelera (anuladas) y restaurar son del administrador.
 */
class CotizacionController extends Controller
{
    public function __construct(private Cotizaciones $cotizaciones) {}

    /** ?buscar= (número o cliente) &estado= &desde= &hasta= */
    public function index(Request $request): View
    {
        Cotizacion::marcarVencidas();
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:80'], 'estado' => ['nullable', 'in:vigente,aceptada,vencida'],
            'desde' => ['nullable', 'date'], 'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        $cotizaciones = Cotizacion::with('cliente')->withCount('detalles')->filtrar($filtros)
            ->orderByDesc('fecha')->orderByDesc('id')
            ->paginate($this->porPagina($request))->withQueryString();

        return view('panel.cotizaciones.index', ['cotizaciones' => $cotizaciones, 'filtrando' => array_filter($filtros) !== []]);
    }

    public function create(): View
    {
        $cotizacion = new Cotizacion;
        $cotizacion->vigencia_dias = 15;
        $cotizacion->descuento = 0;

        return view('panel.cotizaciones.create', $this->formulario($cotizacion));
    }

    public function store(CotizacionRequest $request): RedirectResponse
    {
        $cotizacion = $this->cotizaciones->guardar(new Cotizacion, $request->validated());

        return redirect()->route('panel.cotizaciones.show', $cotizacion)
            ->with('estado', "Se guardó la cotización {$cotizacion->numero} por L ".number_format((float) $cotizacion->total, 2).'.');
    }

    public function show(Cotizacion $cotizacion): View
    {
        Cotizacion::marcarVencidas();
        $cotizacion->refresh()->load(['detalles.producto', 'cliente', 'creador', 'editor']);

        return view('panel.cotizaciones.show', compact('cotizacion'));
    }

    /** Versión lista para imprimir o guardar como PDF desde el navegador. */
    public function imprimir(Cotizacion $cotizacion): View
    {
        $cotizacion->load(['detalles.producto', 'cliente', 'creador']);

        return view('panel.cotizaciones.imprimir', compact('cotizacion'));
    }

    /** Descarga el PDF (DomPDF), tamaño carta. */
    public function pdf(Cotizacion $cotizacion): Response
    {
        $cotizacion->load(['detalles.producto', 'cliente', 'creador']);

        return Pdf::loadView('panel.cotizaciones.pdf', compact('cotizacion'))
            ->setPaper('letter')->download("Cotizacion-{$cotizacion->numero}.pdf");
    }

    public function edit(Cotizacion $cotizacion): View|RedirectResponse
    {
        if (! $cotizacion->editable()) {
            return redirect()->route('panel.cotizaciones.show', $cotizacion)->with('error', 'Solo se puede editar una cotización vigente.');
        }

        return view('panel.cotizaciones.edit', $this->formulario($cotizacion->load('detalles.producto')));
    }

    public function update(CotizacionRequest $request, Cotizacion $cotizacion): RedirectResponse
    {
        $this->cotizaciones->guardar($cotizacion, $request->validated());

        return redirect()->route('panel.cotizaciones.show', $cotizacion)->with('estado', "Se actualizó la cotización {$cotizacion->numero}.");
    }

    /** Anular = enviar a la papelera con estado "anulada" (409 si ya es venta). */
    public function destroy(Cotizacion $cotizacion): RedirectResponse
    {
        $this->enviarAPapelera(Cotizacion::class, $cotizacion->id);

        return redirect()->route('panel.cotizaciones.index')->with('estado', "Se anuló la cotización {$cotizacion->numero}.");
    }

    public function papelera(Request $request): View
    {
        $cotizaciones = Cotizacion::onlyTrashed()->with(['cliente', 'eliminador'])
            ->filtrar($request->only('buscar'))->orderByDesc('deleted_at')
            ->paginate($this->porPagina($request))->withQueryString();

        return view('panel.cotizaciones.papelera', compact('cotizaciones'));
    }

    public function restaurar(int $id): RedirectResponse
    {
        $cotizacion = $this->sacarDePapelera(Cotizacion::class, $id);

        return redirect()->route('panel.cotizaciones.show', $cotizacion)
            ->with('estado', "Se restauró la cotización {$cotizacion->numero} como ".mb_strtolower(Cotizacion::ESTADOS[$cotizacion->estado]).'.');
    }

    /** Catálogo de productos para el buscador del formulario (precio y disponible de este momento). */
    private function formulario(Cotizacion $cotizacion): array
    {
        $productos = Producto::orderBy('nombre')->get(['id', 'codigo', 'nombre', 'unidad', 'precio', 'existencia', 'existencia_reservada'])
            ->map(fn (Producto $p) => [
                'id' => $p->id, 'codigo' => $p->codigo, 'nombre' => $p->nombre,
                'unidad' => Producto::UNIDADES[$p->unidad], 'precio' => (float) $p->precio, 'disponible' => $p->disponible(),
            ]);

        return [
            'cotizacion' => $cotizacion,
            'productos' => $productos,
            'clientes' => Cliente::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']),
        ];
    }
}
