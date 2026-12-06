{{-- Disponibilidad que se actualiza sola (public/js/tienda.js busca [data-disponibilidad]). --}}
@php($estado = $producto->estadoExistencia())
@php($cantidad = rtrim(rtrim(number_format($producto->disponible(), 2, '.', ','), '0'), '.'))
<p class="disponibilidad disponibilidad--{{ $estado }}" data-disponibilidad="{{ $producto->id }}" data-valor="{{ $estado }}|{{ $producto->disponible() }}" @if ($anunciar ?? false) aria-live="polite"@endif>
    <span class="disponibilidad__punto" aria-hidden="true"></span>
    <span data-texto>{{ match ($estado) {
        'disponible' => $cantidad.($cantidad === '1' ? ' disponible' : ' disponibles'),
        'bajo' => 'Últimas unidades: '.$cantidad,
        default => 'Agotado',
    } }}</span>
</p>
