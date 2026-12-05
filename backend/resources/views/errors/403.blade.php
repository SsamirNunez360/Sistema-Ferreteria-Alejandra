@extends('layouts.sitio')

@section('titulo', 'Acceso denegado')

@section('contenido')
    <x-banda-titulo titulo="Acceso denegado" />
    <section class="seccion">
        <div class="contenedor tarjeta centrada">
            <h2>Error 403</h2>
            <p>{{ $exception->getMessage() ?: 'No tiene permiso para esta acción.' }}</p>
            <a href="{{ auth()->check() ? route('panel.inicio') : route('inicio') }}" class="btn btn--primario">Volver</a>
        </div>
    </section>
@endsection
