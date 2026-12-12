<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Estado de cuenta — {{ $cliente->nombre }}</title>
    {{-- Plantilla para DomPDF: solo CSS sencillo y tablas (no admite grid ni flex). --}}
    <style>
        @page { margin: 1.6cm 1.5cm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; color: #323F4B; }
        table { width: 100%; border-collapse: collapse; }
        .encabezado td { vertical-align: top; }
        .encabezado .emblema { width: 54px; padding-right: 12px; }
        .tienda { font-size: 20px; font-weight: bold; color: #0B1F3A; }
        .gris { color: #52606D; }
        .titulo { font-size: 20px; font-weight: bold; color: #123F8C; text-align: right; }
        .derecha { text-align: right; }
        .linea { border-bottom: 3px solid #123F8C; margin: 10px 0 14px; }
        .resumen td { padding: 8px; border: 1px solid #D9DEE5; width: 33%; }
        .resumen strong { display: block; font-size: 15px; color: #0B1F3A; }
        h2 { font-size: 13px; color: #0B1F3A; margin: 18px 0 6px; }
        .tabla th { background: #F2F4F7; color: #0B1F3A; text-align: left; padding: 6px; border-bottom: 2px solid #0B1F3A; }
        .tabla td { padding: 6px; border-bottom: 1px solid #D9DEE5; }
        .tabla .num { text-align: right; white-space: nowrap; }
        .tabla tfoot td { font-weight: bold; border-top: 2px solid #0B1F3A; border-bottom: 0; }
        .pie { margin-top: 24px; padding-top: 8px; border-top: 1px solid #D9DEE5; font-size: 9px; color: #52606D; }
    </style>
</head>
<body>
    <table class="encabezado">
        <tr>
            <td class="emblema"><x-logo-documento :pdf="true" /></td>
            <td>
                <div class="tienda">{{ config('tienda.nombre') }}</div>
                <div class="gris">{{ config('tienda.direccion') }}@if (config('tienda.telefono'))<br>Tel. {{ config('tienda.telefono') }}@endif</div>
            </td>
            <td class="derecha">
                <div class="titulo">Estado de cuenta</div>
                Fecha: {{ now()->format('d/m/Y') }}
            </td>
        </tr>
    </table>
    <div class="linea"></div>

    <p>
        <strong>Cliente:</strong> {{ $cliente->nombre }}
        @if ($cliente->identidadLegible())<br><strong>DNI / RTN:</strong> {{ $cliente->identidadLegible() }}@endif
        @if ($cliente->telefonoLegible())<br><strong>Teléfono:</strong> {{ $cliente->telefonoLegible() }}@endif
    </p>

    <table class="resumen">
        <tr>
            <td>Saldo pendiente<strong>@lempiras($cliente->saldo)</strong></td>
            <td>Límite de crédito<strong>{{ $cliente->tieneCredito() ? 'L '.number_format((float) $cliente->limite_credito, 2) : 'Solo contado' }}</strong></td>
            <td>Crédito disponible<strong>@lempiras($cliente->creditoDisponible())</strong></td>
        </tr>
    </table>

    <h2>Compras al crédito</h2>
    @if ($ventasCredito->isEmpty())
        <p class="gris">No tiene compras al crédito.</p>
    @else
        <table class="tabla">
            <thead><tr><th>Venta</th><th>Fecha</th><th class="num">Total</th><th class="num">Abonado</th><th class="num">Pendiente</th></tr></thead>
            <tbody>
                @foreach ($ventasCredito as $venta)
                    <tr>
                        <td>{{ $venta->numero }}</td>
                        <td>{{ $venta->fecha->format('d/m/Y') }}</td>
                        <td class="num">@lempiras($venta->total)</td>
                        <td class="num">@lempiras($venta->pagado)</td>
                        <td class="num">@lempiras($venta->pendiente())</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="2">Totales</td><td class="num">@lempiras($totalComprado)</td><td class="num">@lempiras($totalAbonado)</td><td class="num">@lempiras($cliente->saldo)</td></tr>
            </tfoot>
        </table>
    @endif

    @if ($abonos->isNotEmpty())
        <h2>Abonos recibidos</h2>
        <table class="tabla">
            <thead><tr><th>Fecha</th><th>Venta</th><th class="num">Monto</th><th>Nota</th></tr></thead>
            <tbody>
                @foreach ($abonos as $abono)
                    <tr>
                        <td>{{ $abono->fecha->format('d/m/Y') }}</td>
                        <td>{{ $ventasCredito->firstWhere('id', $abono->venta_id)?->numero }}</td>
                        <td class="num">@lempiras($abono->monto)</td>
                        <td>{{ $abono->nota }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="pie">Precios con ISV incluido. Si encuentra alguna diferencia, comuníquese con nosotros.</div>
</body>
</html>
