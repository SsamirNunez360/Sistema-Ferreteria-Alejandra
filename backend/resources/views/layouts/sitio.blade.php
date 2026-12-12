<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('titulo')@yield('titulo') | @endif{{ config('tienda.nombre') }}</title>
    <meta name="description" content="@yield('descripcion', config('tienda.nombre').' — '.config('tienda.lema').'. '.config('tienda.direccion').'.')">
    @if (request()->routeIs('login', 'panel.*', 'tienda.carrito*', 'tienda.consultar', 'tienda.pedido.recibido'))
        <meta name="robots" content="noindex">
    @endif
    <meta name="theme-color" content="#0B1F3A">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" type="image/vnd.microsoft.icon" sizes="16x16 32x32 48x48">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('css/componentes.css') }}">
    <link rel="stylesheet" href="{{ asset('css/encabezado.css') }}">
    @stack('estilos')
</head>
<body>
    <a class="saltar" href="#contenido">Saltar al contenido</a>
    @include('partials.encabezado')

    <main id="contenido" class="principal">
        @if (session('estado'))
            <div class="contenedor" style="padding-top: 1rem">
                <div class="alerta alerta--exito" role="status">{{ session('estado') }}</div>
            </div>
        @endif
        {{-- En el panel los errores los muestra layouts.panel. --}}
        @if (session('error') && ! request()->is('panel*'))
            <div class="contenedor" style="padding-top: 1rem">
                <div class="alerta alerta--error" role="alert">{{ session('error') }}</div>
            </div>
        @endif
        @if (session('agregado'))
            <div class="contenedor" style="padding-top: 1rem">
                <div class="alerta alerta--exito aviso-carrito" role="status">
                    <span>Se agregó «{{ session('agregado') }}» a su pedido.</span>
                    <a href="{{ route('tienda.carrito') }}" class="btn btn--primario btn--chico">Ver mi pedido</a>
                </div>
            </div>
        @endif
        @yield('contenido')
    </main>

    @include('partials.pie')

    <script src="{{ asset('js/sitio.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
