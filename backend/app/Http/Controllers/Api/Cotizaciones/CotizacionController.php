<?php

namespace App\Http\Controllers\Api\Cotizaciones;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cotizacion\CotizacionRequest;
use App\Http\Resources\CotizacionResource;
use App\Models\Cotizacion;
use App\Services\Cotizaciones\Cotizaciones;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Módulo 2 · Cotizaciones (API). El precio de cada línea lo pone el servidor.
 * Body: {cliente_id?|cliente_nombre, vigencia_dias: 7|15|30, descuento?, notas?, productos: [{producto_id, cantidad}]}
 */
class CotizacionController extends Controller
{
    public function __construct(private Cotizaciones $cotizaciones) {}

    /** GET /api/cotizaciones ?buscar= &estado=vigente|aceptada|vencida &desde= &hasta= &per_page= */
    public function index(Request $request): AnonymousResourceCollection
    {
        Cotizacion::marcarVencidas();
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:80'], 'estado' => ['nullable', 'in:vigente,aceptada,vencida'],
            'desde' => ['nullable', 'date'], 'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        $cotizaciones = Cotizacion::with('cliente')->withCount('detalles')->filtrar($filtros)
            ->orderByDesc('fecha')->orderByDesc('id')
            ->paginate($this->porPagina($request))->withQueryString();

        return CotizacionResource::collection($cotizaciones);
    }

    public function show(int $id): CotizacionResource
    {
        Cotizacion::marcarVencidas();

        return new CotizacionResource(Cotizacion::with(['detalles.producto', 'cliente'])->findOrFail($id));
    }

    /** GET /api/cotizaciones/{id}/pdf: el mismo documento del panel, como archivo PDF. */
    public function pdf(int $id): Response
    {
        $cotizacion = Cotizacion::with(['detalles.producto', 'cliente', 'creador'])->findOrFail($id);

        return Pdf::loadView('panel.cotizaciones.pdf', compact('cotizacion'))
            ->setPaper('letter')->download("Cotizacion-{$cotizacion->numero}.pdf");
    }

    public function store(CotizacionRequest $request): JsonResponse
    {
        $cotizacion = $this->cotizaciones->guardar(new Cotizacion, $request->validated());

        return (new CotizacionResource($cotizacion->load('cliente')))->response()->setStatusCode(201);
    }

    /** 422 si no está vigente (aceptada, vencida). */
    public function update(CotizacionRequest $request, int $id): CotizacionResource
    {
        Cotizacion::marcarVencidas();
        $cotizacion = $this->cotizaciones->guardar(Cotizacion::findOrFail($id), $request->validated());

        return new CotizacionResource($cotizacion->load('cliente'));
    }

    /** Anular: va a la papelera con estado "anulada"; 409 si ya se convirtió en venta. */
    public function destroy(int $id): Response
    {
        $this->enviarAPapelera(Cotizacion::class, $id);

        return response()->noContent();
    }

    /** GET /api/cotizaciones/papelera ?buscar= */
    public function papelera(Request $request): AnonymousResourceCollection
    {
        $cotizaciones = Cotizacion::onlyTrashed()->with('cliente')->filtrar($request->only('buscar'))
            ->orderByDesc('deleted_at')->paginate($this->porPagina($request))->withQueryString();

        return CotizacionResource::collection($cotizaciones);
    }

    public function restaurar(int $id): CotizacionResource
    {
        return new CotizacionResource($this->sacarDePapelera(Cotizacion::class, $id)->load(['detalles.producto', 'cliente']));
    }
}
