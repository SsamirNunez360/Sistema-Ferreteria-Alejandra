@extends('layouts.panel')

@section('titulo', 'Editar '.$cotizacion->numero)

@section('panel')
    <div class="cabecera">
        <h2>Editar cotización {{ $cotizacion->numero }}</h2>
        <a href="{{ route('panel.cotizaciones.show', $cotizacion) }}" class="btn btn--borde">Cancelar</a>
    </div>
    <form method="POST" action="{{ route('panel.cotizaciones.update', $cotizacion) }}" class="tarjeta" data-cotizacion novalidate>
        @csrf
        @method('PUT')
        @include('panel.cotizaciones._formulario')
        <p class="ayuda">Al guardar se actualizan los precios al valor actual de cada producto y la vigencia se cuenta desde el {{ $cotizacion->fecha->format('d/m/Y') }}.</p>
        <div class="form-acciones">
            <button type="submit" class="btn btn--primario">Guardar cambios</button>
            <a href="{{ route('panel.cotizaciones.show', $cotizacion) }}" class="btn btn--borde">Cancelar</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/cotizacion.js') }}" defer></script>
@endpush
