{{-- Encabezado: barra de contacto, fila blanca con logo y buscador, y franja de categorías (solo en la tienda). --}}
@php($enTienda = ! request()->is('panel*', 'login'))
<header class="encabezado">
    <div class="encabezado__contacto">
        <div class="contenedor encabezado__contacto-fila">
            <span class="encabezado__ubicacion">
                <span>{{ config('tienda.direccion') }}</span>
                @if (config('tienda.horario'))<span>{{ config('tienda.horario') }}</span>@endif
            </span>
            <span class="encabezado__contacto-enlaces">
                <a href="{{ route('tienda.consultar') }}">Consultar mi pedido</a>
                @if (config('tienda.telefono'))
                    <a href="tel:{{ preg_replace('/\D/', '', config('tienda.telefono')) }}">Tel. {{ config('tienda.telefono') }}</a>
                @endif
                @auth
                    <a href="{{ route('panel.inicio') }}">Panel</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Salir</button></form>
                @else
                    <a href="{{ route('login') }}">Acceso del personal</a>
                @endauth
            </span>
        </div>
    </div>

    <div class="contenedor encabezado__principal">
        @include('partials.marca')

        @if ($enTienda)
            @include('tienda._buscador', ['id' => 'buscar-encabezado', 'categorias' => $categoriasMenu])
            <a class="encabezado__carrito" href="{{ route('tienda.carrito') }}" @if (request()->routeIs('tienda.carrito')) aria-current="page" @endif
               aria-label="Mi pedido{{ $carritoProductos ? ', '.$carritoProductos.($carritoProductos === 1 ? ' producto' : ' productos') : ', vacío' }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/>
                </svg>
                <span>Mi pedido</span>
                @if ($carritoProductos)<span class="encabezado__contador" aria-hidden="true">{{ $carritoProductos }}</span>@endif
            </a>
            @if (config('tienda.whatsapp'))
                <a class="encabezado__whatsapp" href="https://wa.me/{{ config('tienda.whatsapp') }}" target="_blank" rel="noopener">
                    <small>¿Necesita ayuda?</small><strong>Escríbanos</strong>
                </a>
            @endif
        @endif
    </div>

    @if ($enTienda)
        <nav class="franja" aria-label="Categorías">
            <div class="contenedor">
                <ul class="franja__lista">
                    <li><a href="{{ route('inicio') }}" @if (request()->routeIs('inicio')) aria-current="page" @endif>Inicio</a></li>
                    <li><a href="{{ route('tienda.catalogo') }}" @if (request()->routeIs('tienda.catalogo') && ! request('categoria')) aria-current="page" @endif>Todos los productos</a></li>
                    @foreach ($categoriasMenu as $c)
                        <li><a href="{{ route('tienda.catalogo', ['categoria' => $c->slug]) }}" @if (request('categoria') === $c->slug) aria-current="page" @endif>{{ $c->nombre }}</a></li>
                    @endforeach
                </ul>
            </div>
        </nav>
    @endif
</header>
