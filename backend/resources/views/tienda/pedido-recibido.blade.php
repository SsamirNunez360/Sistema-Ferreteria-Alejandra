@extends('layouts.sitio')

@section('titulo', 'Pedido '.$pedido->numero.' recibido')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/tienda.css') }}">
@endpush

@section('contenido')
    <div class="contenedor recibido">
        <div class="recibido__cabeza">
            <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/><path d="m7.5 12.5 3 3 6-6.5"/>
            </svg>
            <div>
                <h1 class="pagina-titulo">Recibimos su pedido</h1>
                <p>Número de pedido <strong class="recibido__numero">{{ $pedido->numero }}</strong></p>
            </div>
        </div>

        <div class="recibido__columnas">
            <section aria-labelledby="titulo-sigue">
                <h2 id="titulo-sigue" class="carrito__subtitulo">¿Qué sigue?</h2>
                <ol class="recibido__pasos">
                    <li>Le llamamos al <strong>{{ $pedido->telefonoLegible() }}</strong> para confirmar.</li>
                    <li>Cuando esté listo le avisamos para que pase a recogerlo.</li>
                    <li>Paga en la tienda al recogerlo: {{ config('tienda.direccion') }}.</li>
                </ol>
                <p class="carrito__nota">
                    Los productos quedan apartados por {{ config('tienda.pedido_reserva_horas') }} horas.
                    Guarde su número de pedido para <a href="{{ route('tienda.consultar', ['numero' => $pedido->numero]) }}">consultar cómo va</a>.
                </p>
                @if (config('tienda.whatsapp'))
                    @php($mensaje = "Hola, hice el pedido {$pedido->numero} a nombre de {$pedido->cliente_nombre} por L ".number_format((float) $pedido->total, 2).'.')
                    <a class="btn btn--whatsapp" href="https://wa.me/{{ config('tienda.whatsapp') }}?text={{ rawurlencode($mensaje) }}" target="_blank" rel="noopener">Avisar por WhatsApp</a>
                @endif
            </section>

            <section aria-labelledby="titulo-resumen">
                <h2 id="titulo-resumen" class="carrito__subtitulo">Resumen</h2>
                @include('tienda._pedido-lineas')
            </section>
        </div>
    </div>
@endsection
