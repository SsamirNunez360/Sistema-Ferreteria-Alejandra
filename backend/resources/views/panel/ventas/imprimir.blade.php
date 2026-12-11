<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Venta {{ $venta->numero }} | {{ config('tienda.nombre') }}</title>
    <link rel="stylesheet" href="{{ asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('css/imprimir.css') }}">
</head>
<body class="documento">
    <div class="documento__barra no-imprimir">
        <button type="button" class="btn btn--primario" onclick="window.print()">Imprimir</button>
        <a href="{{ route('panel.ventas.show', $venta) }}" class="btn btn--borde">Volver a la venta</a>
    </div>
    <main class="hoja">
        <header class="hoja__encabezado">
            <div>
                <strong class="hoja__tienda">{{ config('tienda.nombre') }}</strong>
                <p>{{ config('tienda.direccion') }}</p>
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
