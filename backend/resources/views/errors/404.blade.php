@extends('layouts.sitio')

@section('titulo', 'Página no encontrada')

@section('contenido')
    <x-banda-titulo titulo="Página no encontrada" />
    <section class="seccion">
        <div class="contenedor tarjeta centrada">
            <h2>Error 404</h2>
            <p>La página que busca no existe o cambió de dirección.</p>
            <a href="{{ route('inicio') }}" class="btn btn--primario">Ir al inicio</a>
        </div>
    </section>
@endsection
