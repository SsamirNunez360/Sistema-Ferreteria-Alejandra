@extends('layouts.panel')

@section('titulo', 'Nueva cotización')

@section('panel')
    <div class="cabecera">
        <h2>Nueva cotización</h2>
        <a href="{{ route('panel.cotizaciones.index') }}" class="btn btn--borde">Cancelar</a>
    </div>
    <form method="POST" action="{{ route('panel.cotizaciones.store') }}" class="tarjeta" data-cotizacion novalidate>
        @csrf
        @include('panel.cotizaciones._formulario')
        <div class="form-acciones">
            <button type="submit" class="btn btn--primario">Guardar cotización</button>
            <a href="{{ route('panel.cotizaciones.index') }}" class="btn btn--borde">Cancelar</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/cotizacion.js') }}" defer></script>
@endpush
