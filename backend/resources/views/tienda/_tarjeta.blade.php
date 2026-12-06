{{-- Tarjeta del catálogo. Uso: @include('tienda._tarjeta', ['producto' => $p]) --}}
@php($url = route('tienda.producto', $producto->slug))
<article class="producto">
    <a href="{{ $url }}" class="producto__imagen" tabindex="-1" aria-hidden="true">
        @if ($producto->fotoUrl())
            <img src="{{ $producto->fotoUrl() }}" alt="" loading="lazy" width="320" height="240">
        @else
            <span class="producto__sin-foto">@include('tienda._icono', ['slug' => $producto->categoria?->slug])</span>
        @endif
    </a>
    <div class="producto__cuerpo">
        <span class="producto__codigo">{{ $producto->codigo }}</span>
        <h3 class="producto__nombre"><a href="{{ $url }}">{{ $producto->nombre }}</a></h3>
        @if ($producto->marca)
            <span class="producto__marca">{{ $producto->marca }}</span>
        @endif
        <p class="producto__precio">
            <strong>@lempiras($producto->precio)</strong>
            <span>/ {{ mb_strtolower(\App\Models\Producto::UNIDADES[$producto->unidad]) }}</span>
        </p>
        @include('tienda._disponibilidad')
    </div>
</article>
