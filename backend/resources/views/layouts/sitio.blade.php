<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('titulo')@yield('titulo') | @endif{{ config('tienda.nombre') }}</title>
    <meta name="description" content="@yield('descripcion', config('tienda.nombre').' — '.config('tienda.lema').'. '.config('tienda.direccion').'.')">
    <meta name="theme-color" content="#1F2933">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap">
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
        @yield('contenido')
    </main>

    @include('partials.pie')

    {{-- Burbuja de WhatsApp en la tienda (no en el panel). --}}
    @if (config('tienda.whatsapp') && ! request()->is('panel*', 'login'))
        <a class="whatsapp-flotante" href="https://wa.me/{{ config('tienda.whatsapp') }}" target="_blank" rel="noopener" aria-label="Escríbanos por WhatsApp">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21l1.7-4.7A8.5 8.5 0 1 1 8 19.6z"/><path d="M9 9.5c.3 2.2 2.3 4.2 4.5 4.5l1-1 2 1-.5 1.5c-3.5 0-7-3.5-7-7l1.5-.5 1 2z"/></svg>
            <span class="whatsapp-flotante__texto">¿Dudas? Escríbanos</span>
        </a>
    @endif
    <script src="{{ asset('js/sitio.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
