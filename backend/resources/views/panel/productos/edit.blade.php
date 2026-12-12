@extends('layouts.panel')

@section('titulo', 'Editar producto')

@section('panel')
    <div class="cabecera">
        <div>
            <h2>Editar producto</h2>
            <span class="ayuda">{{ $producto->nombre }}</span>
        </div>
    </div>
    <form method="POST" action="{{ route('panel.productos.update', $producto) }}" enctype="multipart/form-data" class="tarjeta formulario" novalidate>
        @csrf
        @method('PUT')
        @include('panel.productos._formulario')
        <div class="form-acciones">
            <button type="submit" class="btn btn--primario">Guardar cambios</button>
            <a href="{{ route('panel.productos.show', $producto) }}" class="btn btn--borde">Cancelar</a>
        </div>
    </form>
@endsection
