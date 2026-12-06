@extends('layouts.sitio')

@section('titulo', 'Créditos de las fotos')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/tienda.css') }}">
@endpush

{{-- Atribución que piden las licencias Creative Commons de las fotos de demostración. --}}
@section('contenido')
    <x-banda-titulo titulo="Créditos de las fotos"
        subtitulo="Las fotos de los productos de demostración son ilustrativas y vienen de Wikimedia Commons, con licencias libres." />

    <div class="contenedor seccion">
        @if ($productos->isEmpty())
            <p>No hay fotos de demostración asignadas.</p>
        @else
            <div style="overflow-x: auto">
                <table class="creditos">
                    <thead>
                        <tr><th scope="col">Foto</th><th scope="col">Producto</th><th scope="col">Autor</th><th scope="col">Licencia</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($productos as $fila)
                            @php([$producto, $credito] = [$fila['producto'], $fila['credito']])
                            <tr>
                                <td><img src="{{ $producto->fotoUrl() }}" alt="" loading="lazy" width="64" height="48"></td>
                                <td><a href="{{ route('tienda.producto', $producto->slug) }}">{{ $producto->nombre }}</a></td>
                                <td><a href="{{ $credito['pagina'] }}" target="_blank" rel="noopener">{{ $credito['autor'] }}</a></td>
                                <td>
                                    @if ($credito['licencia_url'])
                                        <a href="{{ $credito['licencia_url'] }}" target="_blank" rel="noopener license">{{ $credito['licencia'] }}</a>
                                    @else
                                        {{ $credito['licencia'] }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
