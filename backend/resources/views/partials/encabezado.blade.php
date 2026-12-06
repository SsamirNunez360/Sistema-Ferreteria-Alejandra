<header class="encabezado">
    <div class="contenedor encabezado__barra">
        @include('partials.marca')

        <button type="button" class="encabezado__hamburguesa" aria-expanded="false" aria-controls="menu-principal" data-menu-boton>
            <span aria-hidden="true" data-icono>☰</span> Menú
        </button>

        <nav id="menu-principal" class="menu" aria-label="Menú principal">
            <ul class="menu__lista">
                <li><a href="{{ route('inicio') }}" @class(['menu__enlace', 'menu__enlace--activo' => request()->routeIs('inicio')])>Inicio</a></li>
                <li><a href="{{ route('tienda.catalogo') }}" @class(['menu__enlace', 'menu__enlace--activo' => request()->routeIs('tienda.*')])>Productos</a></li>
                @if (config('tienda.whatsapp'))
                    <li><a class="menu__enlace" href="https://wa.me/{{ config('tienda.whatsapp') }}" target="_blank" rel="noopener">WhatsApp</a></li>
                @endif
            </ul>

            <div class="menu__sesion">
                @auth
                    <a href="{{ route('panel.inicio') }}" class="btn btn--primario btn--chico">Panel</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn--borde-claro btn--chico">Salir</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn--borde-claro btn--chico">Personal</a>
                @endauth
            </div>
        </nav>
    </div>
</header>
