@php($movil = $movil ?? false)
<ul class="franja__lista">
    @unless ($movil)
        <li><a href="{{ route('inicio') }}" @if (request()->routeIs('inicio')) aria-current="page" @endif>Inicio</a></li>
    @endunless
    <li class="franja__todos">
        <a href="{{ route('tienda.catalogo') }}" @if (request()->routeIs('tienda.catalogo') && ! request('categoria')) aria-current="page" @endif>
            Todos los productos
            @if ($movil)<span aria-hidden="true">→</span>@endif
        </a>
    </li>
    @foreach ($categoriasMenu as $categoria)
        <li>
            <a href="{{ route('tienda.catalogo', ['categoria' => $categoria->slug]) }}" @if (request('categoria') === $categoria->slug) aria-current="page" @endif>
                @if ($movil)
                    @include('tienda._icono', ['slug' => $categoria->slug])
                @endif
                <span>{{ $categoria->nombre }}</span>
            </a>
        </li>
    @endforeach
</ul>
