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
