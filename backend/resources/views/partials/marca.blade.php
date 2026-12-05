{{-- Logo del negocio: usa public/img/logo.webp si existe; si no, las iniciales del nombre. --}}
@php($nombre = config('tienda.nombre'))
<a href="{{ route('inicio') }}" class="marca" aria-label="{{ $nombre }}, ir al inicio">
    @if (file_exists(public_path('img/logo.webp')))
        <img class="marca__logo" src="{{ asset('img/logo.webp') }}" alt="" width="48" height="48">
    @else
        <span class="marca__iniciales" aria-hidden="true">{{ collect(explode(' ', $nombre))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('') }}</span>
    @endif
    <span class="marca__texto">
        <strong>{{ $nombre }}</strong>
        <small>{{ config('tienda.lema') }}</small>
    </span>
</a>
