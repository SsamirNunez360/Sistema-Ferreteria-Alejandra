@extends('layouts.panel')

@section('titulo', 'Editar usuario')

@section('panel')
    <div class="cabecera">
        <div>
            <h2>Editar usuario</h2>
            <span class="ayuda">{{ $usuario->name }}</span>
        </div>
    </div>

    <form method="POST" action="{{ route('panel.usuarios.update', $usuario) }}" class="tarjeta formulario">
        @csrf
        @method('PUT')
        @include('panel.usuarios._formulario')

        <div class="form-acciones">
            <button type="submit" class="btn btn--primario">Guardar cambios</button>
            <a href="{{ route('panel.usuarios.index') }}" class="btn btn--borde">Cancelar</a>
        </div>
    </form>
@endsection
