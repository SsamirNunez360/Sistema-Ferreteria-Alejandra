@extends('layouts.sitio')

{{-- Plantilla del panel: menú de módulos + contenido. Las vistas usan @section('panel'). --}}
@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/panel.css') }}">
@endpush

@section('contenido')
    <nav class="panel__menu" aria-label="Módulos del panel">
        <div class="contenedor">
            <ul>
                @foreach (config('tienda.modulos') as $ruta => $modulo)
                    @if (auth()->user()->tieneRol(...$modulo['roles']))
                        <li>
                            <a href="{{ route($ruta) }}" @if (request()->routeIs(str_replace('.index', '.*', $ruta))) aria-current="page" @endif>
                                {{ $modulo['texto'] }}
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>
        </div>
    </nav>

    <div class="contenedor panel">
        @if (session('error'))
            <div class="alerta alerta--error" role="alert">{{ session('error') }}</div>
        @endif
        @yield('panel')
    </div>
@endsection
