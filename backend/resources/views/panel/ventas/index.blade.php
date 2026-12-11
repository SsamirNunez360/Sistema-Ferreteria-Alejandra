@extends('layouts.panel')

@section('titulo', 'Ventas (POS)')

@section('panel')
    <div class="cabecera">
        <h2>Ventas (POS)</h2>
        <a href="{{ route('panel.ventas.create') }}" class="btn btn--primario">Nueva venta</a>
    </div>
    @if ($errors->any())
        <p class="alerta alerta--error" role="alert">{{ $errors->first() }}</p>
    @endif
    <form action="{{ route('panel.ventas.index') }}" method="GET" class="filtros" data-filtros-ventas>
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
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="">Todos</option>
                @foreach (\App\Models\Venta::ESTADOS as $valor => $texto)
                    <option value="{{ $valor }}" @selected(request('estado') === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div class="campo">
            <label for="desde">Desde</label>
            <input id="desde" type="date" name="desde" value="{{ request('desde') }}">
        </div>
        <div class="campo">
            <label for="hasta">Hasta</label>
            <input id="hasta" type="date" name="hasta" value="{{ request('hasta') }}">
        </div>
        <button class="btn btn--primario">Filtrar</button>
        <a href="{{ route('panel.ventas.index') }}" class="btn btn--borde">Limpiar</a>
    </form>
    <p id="estado-historial-ventas" class="ayuda" role="status"></p>
    <div id="historial-ventas">@include('panel.ventas._tabla')</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/historial-ventas.js') }}" defer></script>
@endpush
