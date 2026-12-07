@extends('layouts.panel')

@section('titulo', 'Editar '.$cliente->nombre)

@section('panel')
    <div class="cabecera"><h2>Editar cliente</h2></div>
    <form method="POST" action="{{ route('panel.clientes.update', $cliente) }}" class="tarjeta formulario" novalidate>
        @csrf
        @method('PUT')
        @include('panel.clientes._formulario')
        <div class="form-acciones">
            <button type="submit" class="btn btn--primario">Guardar cambios</button>
            <a href="{{ route('panel.clientes.show', $cliente) }}" class="btn btn--borde">Cancelar</a>
        </div>
    </form>
@endsection
