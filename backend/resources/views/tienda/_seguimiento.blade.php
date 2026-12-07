{{-- Avance del pedido: recibido → confirmado → listo → entregado. Un pedido cancelado se muestra aparte. --}}
@if ($pedido->estado === 'cancelado')
    <p class="alerta alerta--error">Este pedido se canceló y los productos ya no están apartados.</p>
@else
    @php($pasos = ['recibido' => 'Recibido', 'confirmado' => 'Confirmado', 'listo' => 'Listo para recoger', 'entregado' => 'Entregado'])
    @php($actual = array_search($pedido->estado, array_keys($pasos)))
    <ol class="seguimiento" aria-label="Avance del pedido">
        @foreach (array_values($pasos) as $i => $texto)
            <li @class(['seguimiento__paso', 'seguimiento__paso--hecho' => $i <= $actual]) @if ($i === $actual) aria-current="step" @endif>
                <span class="seguimiento__punto" aria-hidden="true"></span>{{ $texto }}
            </li>
        @endforeach
    </ol>
@endif
