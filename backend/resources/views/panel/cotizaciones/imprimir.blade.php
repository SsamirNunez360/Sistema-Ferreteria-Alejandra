<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cotización {{ $cotizacion->numero }} | {{ config('tienda.nombre') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600&family=Barlow+Condensed:wght@600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('css/imprimir.css') }}">
</head>
{{-- Documento para imprimir desde el navegador. El PDF descargable sale de pdf.blade.php (DomPDF). --}}
<body class="documento">
    <div class="documento__barra no-imprimir">
        <button type="button" class="btn btn--primario" onclick="window.print()">Imprimir</button>
        <a href="{{ route('panel.cotizaciones.pdf', $cotizacion) }}" class="btn btn--borde">Descargar PDF</a>
        <a href="{{ route('panel.cotizaciones.show', $cotizacion) }}" class="btn btn--borde">Volver</a>
    </div>

    <main class="hoja">
        <header class="hoja__encabezado">
            <div class="hoja__marca">
                <x-logo-documento />
                <div>
                    <strong class="hoja__tienda">{{ config('tienda.nombre') }}</strong>
                    <p>{{ config('tienda.direccion') }}@if (config('tienda.telefono'))<br>Tel. {{ config('tienda.telefono') }}@endif</p>
                </div>
            </div>
            <div class="hoja__numero">
                <h1>Cotización</h1>
                <p><strong>{{ $cotizacion->numero }}</strong><br>Fecha: {{ $cotizacion->fecha->format('d/m/Y') }}<br>Válida hasta: {{ $cotizacion->vence_el->format('d/m/Y') }}</p>
            </div>
        </header>

        <p class="hoja__cliente"><strong>Cliente:</strong> {{ $cotizacion->nombreCliente() }}</p>

        @include('panel.cotizaciones._detalle')

        @if ($cotizacion->notas)
            <p class="hoja__notas"><strong>Notas:</strong> {!! nl2br(e($cotizacion->notas)) !!}</p>
        @endif

        <footer class="hoja__pie">
            <p>Esta cotización no aparta producto: la existencia se confirma al momento de la compra.</p>
            <p>Atendido por {{ $cotizacion->creador?->name ?? '—' }}.</p>
        </footer>
    </main>
</body>
</html>
