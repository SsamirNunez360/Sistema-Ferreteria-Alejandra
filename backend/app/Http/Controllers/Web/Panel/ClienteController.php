<?php

namespace App\Http\Controllers\Web\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cliente\ClienteRequest;
use App\Models\Cliente;
use App\Services\Clientes\Abonos;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Módulo 4 · Clientes y crédito (panel). Administrador y vendedor registran clientes y abonos;
 * el límite de crédito, la papelera y restaurar son del administrador.
 */
class ClienteController extends Controller
{
    public function __construct(private Abonos $abonos) {}

    /** ?buscar= (nombre, DNI/RTN o teléfono) &credito=con_saldo|al_dia|contado &activo=1|0 */
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:80'],
            'credito' => ['nullable', 'in:con_saldo,al_dia,contado'],
            'activo' => ['nullable', 'boolean'],
        ]);

        $buscar = $filtros['buscar'] ?? null;
        $clientes = Cliente::query()
            ->buscar(preg_match('/^[\d\-\s]+$/', (string) $buscar) ? preg_replace('/\D/', '', $buscar) : $buscar)
            ->conCredito($filtros['credito'] ?? null)
            ->when(isset($filtros['activo']), fn ($q) => $q->where('activo', (bool) $filtros['activo']))
            ->orderByDesc('saldo')->orderBy('nombre')
            ->paginate($this->porPagina($request))->withQueryString();

        return view('panel.clientes.index', [
            'clientes' => $clientes,
            'filtrando' => array_filter($filtros, fn ($v) => $v !== null && $v !== '') !== [],
            'porCobrar' => (float) Cliente::sum('saldo'),
            'conSaldo' => Cliente::where('saldo', '>', 0)->count(),
        ]);
    }

    public function create(): View
    {
        $cliente = new Cliente;
        $cliente->activo = true;
        $cliente->limite_credito = 0;

        return view('panel.clientes.create', compact('cliente'));
    }

    public function store(ClienteRequest $request): RedirectResponse
    {
        $cliente = new Cliente;
        $cliente->forceFill($request->datos())->save();

        return redirect()->route('panel.clientes.show', $cliente)->with('estado', "Se registró al cliente «{$cliente->nombre}».");
    }

    /** Ficha con el estado de cuenta: ventas al crédito, abonos y cotizaciones recientes. */
    public function show(Cliente $cliente): View
    {
        $cliente->load(['creador', 'editor']);

        return view('panel.clientes.show', ['cliente' => $cliente] + $this->estadoDeCuenta($cliente) + [
            'cotizaciones' => $cliente->cotizaciones()->latest('fecha')->limit(5)->get(),
        ]);
    }

    /** Estado de cuenta en PDF para entregar o enviar al cliente. */
    public function estadoCuenta(Cliente $cliente): Response
    {
        return Pdf::loadView('panel.clientes.estado-cuenta', ['cliente' => $cliente] + $this->estadoDeCuenta($cliente))
            ->setPaper('letter')->download('Estado-de-cuenta-'.str($cliente->nombre)->slug().'.pdf');
    }

    public function edit(Cliente $cliente): View
    {
        return view('panel.clientes.edit', compact('cliente'));
    }

    public function update(ClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $cliente->forceFill($request->datos())->save();

        return redirect()->route('panel.clientes.show', $cliente)->with('estado', "Se actualizaron los datos de «{$cliente->nombre}».");
    }

    /** POST /panel/clientes/{cliente}/abonos  monto, nota: se aplica a las ventas más antiguas primero. */
    public function abonar(Request $request, Cliente $cliente): RedirectResponse
    {
        $datos = $request->validate(['monto' => ['required', 'numeric', 'min:0.01', 'max:9999999'], 'nota' => ['nullable', 'string', 'max:200']]);
        $abonos = $this->abonos->abonarCuenta($cliente, (float) $datos['monto'], $datos['nota'] ?? null);
        $cliente->refresh();

        $ventas = $abonos->map(fn ($a) => $a->venta->numero)->implode(', ');
        $saldo = (float) $cliente->saldo > 0 ? 'Saldo pendiente: L '.number_format((float) $cliente->saldo, 2).'.' : 'La cuenta quedó al día.';

        return redirect()->route('panel.clientes.show', $cliente)
            ->with('estado', 'Se registró el abono de L '.number_format((float) $datos['monto'], 2)." (ventas {$ventas}). {$saldo}");
    }

    /** 409 si tiene saldo pendiente. */
    public function destroy(Cliente $cliente): RedirectResponse
    {
        $this->enviarAPapelera(Cliente::class, $cliente->id);

        return redirect()->route('panel.clientes.index')->with('estado', "Se envió a «{$cliente->nombre}» a la papelera.");
    }

    public function papelera(Request $request): View
    {
        $clientes = Cliente::onlyTrashed()->with('eliminador')->buscar($request->query('buscar'))
            ->orderByDesc('deleted_at')->paginate($this->porPagina($request))->withQueryString();

        return view('panel.clientes.papelera', compact('clientes'));
    }

    public function restaurar(int $id): RedirectResponse
    {
        $cliente = $this->sacarDePapelera(Cliente::class, $id);

        return redirect()->route('panel.clientes.show', $cliente)->with('estado', "Se restauró a «{$cliente->nombre}».");
    }

    private function estadoDeCuenta(Cliente $cliente): array
    {
        $ventas = $cliente->ventas()->where('forma_pago', 'credito')->with('abonos.usuario')
            ->orderByRaw("case when estado = 'pendiente' then 0 else 1 end")->orderByDesc('fecha')->get();

        return [
            'ventasCredito' => $ventas,
            'abonos' => $ventas->flatMap->abonos->sortByDesc(fn ($a) => $a->fecha->format('Ymd').str_pad((string) $a->id, 10, '0', STR_PAD_LEFT))->values(),
            'totalComprado' => round((float) $ventas->sum('total'), 2),
            'totalAbonado' => round((float) $ventas->sum('pagado'), 2),
        ];
    }
}
