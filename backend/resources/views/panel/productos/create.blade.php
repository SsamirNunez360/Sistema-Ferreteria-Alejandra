@extends('layouts.panel')

@section('titulo', 'Nuevo producto')

@section('panel')
    <div class="cabecera"><h2>Nuevo producto</h2></div>
    <form method="POST" action="{{ route('panel.productos.store') }}" enctype="multipart/form-data" class="tarjeta formulario" novalidate>
        @csrf
        @include('panel.productos._formulario')
        <div class="form-acciones">
            <button type="submit" class="btn btn--primario">Guardar</button>
            <a href="{{ route('panel.productos.index') }}" class="btn btn--borde">Cancelar</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/codigo-producto.js') }}" defer></script>
@endpush
