@extends('layouts.panel')

@section('titulo', 'Nuevo cliente')

@section('panel')
    <div class="cabecera"><h2>Nuevo cliente</h2></div>
    <form method="POST" action="{{ route('panel.clientes.store') }}" class="tarjeta formulario" novalidate>
        @csrf
        @include('panel.clientes._formulario')
        <div class="form-acciones">
            <button type="submit" class="btn btn--primario">Guardar</button>
            <a href="{{ route('panel.clientes.index') }}" class="btn btn--borde">Cancelar</a>
        </div>
    </form>
@endsection
