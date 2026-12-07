@extends('layouts.sitio')

@section('titulo', $pedido ? 'Pedido '.$pedido->numero : 'Consultar mi pedido')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/tienda.css') }}">
@endpush

{{-- Consulta pública: hacen falta el número y el teléfono con que se hizo el pedido. --}}
@section('contenido')
    <div class="contenedor consulta">
        <nav class="migas" aria-label="Ruta">
            <ol>
                <li><a href="{{ route('inicio') }}">Inicio</a></li>
                <li aria-current="page">Consultar mi pedido</li>
            </ol>
        </nav>

        <h1 class="pagina-titulo">Consultar mi pedido</h1>

        <form method="GET" action="{{ route('tienda.consultar') }}" class="consulta__form">
            <div class="campo">
                <label for="numero">Número de pedido</label>
                <input id="numero" name="numero" value="{{ request('numero') }}" placeholder="P-000001" maxlength="12" autocapitalize="characters" required
                       @error('numero') aria-invalid="true" @enderror>
            </div>
            <div class="campo">
                <label for="telefono">Teléfono del pedido</label>
                <input id="telefono" name="telefono" value="{{ request('telefono') }}" placeholder="9876-5432" maxlength="9" inputmode="tel" required>
            </div>
            <button type="submit" class="btn btn--primario">Consultar</button>
        </form>
        @error('numero') <p class="alerta alerta--error" role="alert">{{ $message }}</p> @enderror

        @if ($pedido)
            <section class="consulta__resultado" aria-labelledby="titulo-pedido">
                <h2 id="titulo-pedido" class="carrito__subtitulo">Pedido {{ $pedido->numero }}</h2>
                <p class="carrito__nota">Hecho el {{ $pedido->created_at->format('d/m/Y \a \l\a\s g:i a') }} a nombre de {{ $pedido->cliente_nombre }}.</p>
                @include('tienda._seguimiento')
                @include('tienda._pedido-lineas')
            </section>
        @elseif ($buscando && ! $errors->any())
            <p class="alerta alerta--aviso" role="status">No encontramos un pedido con ese número y teléfono. Revise que estén escritos igual que al hacer el pedido.</p>
        @endif
    </div>
@endsection
