@extends('layouts.panel')

@section('titulo', 'Nuevo usuario')

@section('panel')
    <div class="cabecera"><h2>Nuevo usuario</h2></div>

    <form method="POST" action="{{ route('panel.usuarios.store') }}" class="tarjeta formulario">
        @csrf
        @include('panel.usuarios._formulario')

        <div class="form-acciones">
            <button type="submit" class="btn btn--primario">Registrar usuario</button>
            <a href="{{ route('panel.usuarios.index') }}" class="btn btn--borde">Cancelar</a>
        </div>
    </form>
@endsection
