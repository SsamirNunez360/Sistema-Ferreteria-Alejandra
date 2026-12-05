@extends('layouts.sitio')

@section('titulo', 'La página expiró')

@section('contenido')
    <x-banda-titulo titulo="La página expiró" />
    <section class="seccion">
        <div class="contenedor tarjeta centrada">
            <h2>Error 419</h2>
            <p>Su sesión expiró por inactividad. Vuelva a intentarlo.</p>
            <a href="{{ url()->previous() }}" class="btn btn--primario">Volver</a>
        </div>
    </section>
@endsection
