@extends('layouts.panel')

@php
    $anuladas = $anuladas ?? false;
    $rutaVentas = $anuladas ? 'panel.ventas.papelera' : 'panel.ventas.index';
    $tituloVentas = $anuladas ? 'Ventas anuladas' : 'Ventas (POS)';
@endphp

@section('titulo', $tituloVentas)

@section('panel')
    <div class="cabecera">
        <h2>{{ $tituloVentas }}</h2>
        <div class="cabecera__acciones">
            @if ($anuladas)
                <a href="{{ route('panel.ventas.index') }}" class="btn btn--borde">Volver a ventas</a>
            @else
                <a href="{{ route('panel.cortes-caja.index') }}" class="btn btn--borde">Corte de caja</a>
                @if (auth()->user()->tieneRol('admin'))
                    <a href="{{ route('panel.ventas.papelera') }}" class="btn btn--borde">Ventas anuladas</a>
                @endif
                <a href="{{ route('panel.ventas.create') }}" class="btn btn--primario">Nueva venta</a>
            @endif
        </div>
    </div>
    @if (session('estado'))
        <p class="alerta alerta--exito" role="status">{{ session('estado') }}</p>
    @endif
    @if ($errors->any())
        <p class="alerta alerta--error" role="alert">{{ $errors->first() }}</p>
    @endif
    <form action="{{ route($rutaVentas) }}" method="GET" class="filtros" data-filtros-historial>
        <div class="campo">
            <label for="buscar">Buscar</label>
            <input id="buscar" name="buscar" type="search" value="{{ request('buscar') }}" maxlength="80" placeholder="Número o cliente">
        </div>
        <div class="campo">
            <label for="forma_pago">Forma de pago</label>
            <select id="forma_pago" name="forma_pago">
                <option value="">Todas</option>
                @foreach (\App\Models\Venta::FORMAS_PAGO as $valor => $texto)
                    <option value="{{ $valor }}" @selected(request('forma_pago') === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div class="campo">
            <label for="estado">{{ $anuladas ? 'Estado de pago al anular' : 'Estado' }}</label>
            <select id="estado" name="estado">
                <option value="">Todos</option>
                @foreach (\App\Models\Venta::ESTADOS as $valor => $texto)
                    <option value="{{ $valor }}" @selected(request('estado') === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div class="campo">
            <label for="desde">{{ $anuladas ? 'Anulada desde' : 'Desde' }}</label>
            <input id="desde" type="date" name="desde" value="{{ request('desde') }}">
        </div>
        <div class="campo">
            <label for="hasta">Hasta</label>
            <input id="hasta" type="date" name="hasta" value="{{ request('hasta') }}">
        </div>
        <button class="btn btn--primario">Filtrar</button>
        <a href="{{ route($rutaVentas) }}" class="btn btn--borde">Limpiar</a>
    </form>
    <p id="estado-historial" class="ayuda" role="status"></p>
    <div id="resultados-historial">@include('panel.ventas._tabla')</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/historial-panel.js') }}" defer></script>
@endpush
