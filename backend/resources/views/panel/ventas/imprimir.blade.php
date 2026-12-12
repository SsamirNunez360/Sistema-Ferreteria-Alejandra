<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Venta {{ $venta->numero }} | {{ config('tienda.nombre') }}</title>
    @if ($esPdf ?? false)
        <style>
            @page { margin: 1.5cm; }
            body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #323F4B; }
            .hoja__encabezado { border-bottom: 2pt solid #123F8C; padding-bottom: 10pt; margin-bottom: 14pt; }
            .hoja__encabezado p { margin: 3pt 0; }
            .hoja__marca { position: relative; min-height: 41pt; }
            .hoja__marca img { position: absolute; top: 0; left: 0; }
            .hoja__marca div { margin-left: 51pt; }
            .hoja__tienda { font-size: 15pt; color: #0B1F3A; }
            .hoja__numero h1 { font-size: 19pt; margin: 10pt 0 3pt; color: #123F8C; }
            .tabla { width: 100%; border-collapse: collapse; }
            .tabla th, .tabla td { padding: 6pt; text-align: left; border-bottom: 1px solid #D9DEE5; }
            .tabla thead th { background: #F2F4F7; color: #0B1F3A; }
            .tabla tbody th { font-weight: normal; }
            .tabla .num { text-align: right; white-space: nowrap; }
            .sr-only { display: none; }
            .totales { margin: 12pt 0 0 50%; page-break-inside: avoid; }
            .totales dt { float: left; clear: left; }
            .totales dd { margin: 0; padding-bottom: 4pt; text-align: right; }
            .totales__total { font-size: 12pt; font-weight: bold; color: #0B1F3A; }
            .hoja__pie { clear: both; margin-top: 16pt; padding-top: 4pt; border-top: 1px solid #D9DEE5; font-size: 9pt; }
        </style>
    @else
        <link rel="stylesheet" href="{{ asset('css/base.css') }}">
        <link rel="stylesheet" href="{{ asset('css/imprimir.css') }}">
    @endif
</head>
<body class="documento">
    @unless ($esPdf ?? false)
        <div class="documento__barra no-imprimir">
            <button type="button" class="btn btn--primario" onclick="window.print()">Imprimir</button>
            <a href="{{ route('panel.ventas.pdf', $venta) }}" class="btn btn--borde">Descargar PDF</a>
            <a href="{{ route('panel.ventas.show', $venta) }}" class="btn btn--borde">Volver a la venta</a>
        </div>
    @endunless
    <main class="hoja">
        <header class="hoja__encabezado">
            <div class="hoja__marca">
                <x-logo-documento :pdf="$esPdf ?? false" />
                <div>
                    <strong class="hoja__tienda">{{ config('tienda.nombre') }}</strong>
                    <p>{{ config('tienda.direccion') }}</p>
                </div>
            </div>
            <div class="hoja__numero">
                <h1>Comprobante de venta</h1>
                <p><strong>{{ $venta->numero }}</strong><br>{{ $venta->fecha->format('d/m/Y H:i') }}</p>
            </div>
        </header>
        <p class="hoja__cliente"><strong>Cliente:</strong> {{ $venta->nombreCliente() }}</p>
        <p><strong>Forma de pago:</strong> {{ \App\Models\Venta::FORMAS_PAGO[$venta->forma_pago] }}</p>
        @include('panel.ventas._detalle')
        <footer class="hoja__pie">
            <p>Comprobante interno de venta · Atendido por {{ $venta->creador?->name ?? '—' }}.</p>
        </footer>
    </main>
</body>
</html>
