<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cotización {{ $cotizacion->numero }}</title>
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
        .cliente { margin: 0 0 12px; font-size: 11px; }
        .productos th { background: #F2F4F7; color: #0B1F3A; text-align: left; padding: 6px; border-bottom: 2px solid #0B1F3A; }
        .productos td { padding: 6px; border-bottom: 1px solid #D9DEE5; }
        .productos .num { text-align: right; white-space: nowrap; }
        .totales td { padding: 4px 6px; }
        .total td { font-size: 14px; font-weight: bold; color: #0B1F3A; border-top: 2px solid #0B1F3A; padding-top: 6px; }
        .notas { margin-top: 14px; }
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
                <div class="titulo">Cotización</div>
                <strong>{{ $cotizacion->numero }}</strong><br>
                Fecha: {{ $cotizacion->fecha->format('d/m/Y') }}<br>
                Válida hasta: {{ $cotizacion->vence_el->format('d/m/Y') }}
            </td>
        </tr>
    </table>
    <div class="linea"></div>

    <p class="cliente"><strong>Cliente:</strong> {{ $cotizacion->nombreCliente() }}</p>

    <table class="productos">
        <thead>
            <tr><th>Código</th><th>Producto</th><th class="num">Cantidad</th><th class="num">Precio</th><th class="num">Subtotal</th></tr>
        </thead>
        <tbody>
            @foreach ($cotizacion->detalles as $detalle)
                <tr>
                    <td>{{ $detalle->producto?->codigo }}</td>
                    <td>{{ $detalle->producto?->nombre }}</td>
                    <td class="num">@cantidad($detalle->cantidad) {{ mb_strtolower(\App\Models\Producto::UNIDADES[$detalle->producto?->unidad] ?? '') }}</td>
                    <td class="num">@lempiras($detalle->precio_unitario)</td>
                    <td class="num">@lempiras($detalle->subtotal)</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totales" style="width: 45%; margin-left: 55%; margin-top: 8px">
        <tr><td>Subtotal</td><td class="derecha">@lempiras($cotizacion->subtotal)</td></tr>
        @if ((float) $cotizacion->descuento > 0)
            <tr><td>Descuento</td><td class="derecha">− @lempiras($cotizacion->descuento)</td></tr>
        @endif
        <tr class="gris"><td>Importe gravado {{ (float) $cotizacion->tasa_isv }} %</td><td class="derecha">@lempiras($cotizacion->importe_gravado)</td></tr>
        <tr class="gris"><td>ISV {{ (float) $cotizacion->tasa_isv }} %</td><td class="derecha">@lempiras($cotizacion->isv)</td></tr>
        <tr class="total"><td>Total</td><td class="derecha">@lempiras($cotizacion->total)</td></tr>
    </table>

    @if ($cotizacion->notas)
        <p class="notas"><strong>Notas:</strong> {!! nl2br(e($cotizacion->notas)) !!}</p>
    @endif

    <div class="pie">
        Esta cotización no aparta producto: la existencia se confirma al momento de la compra.<br>
        Atendido por {{ $cotizacion->creador?->name ?? '—' }}.
    </div>
</body>
</html>
