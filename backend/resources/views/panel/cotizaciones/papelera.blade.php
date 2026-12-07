@extends('layouts.panel')

@section('titulo', 'Cotizaciones anuladas')

@section('panel')
    <div class="cabecera">
        <h2>Cotizaciones anuladas</h2>
        <a href="{{ route('panel.cotizaciones.index') }}" class="btn btn--borde">← Volver a cotizaciones</a>
    </div>

    <form method="GET" class="filtros" role="search" style="grid-template-columns: 1fr auto">
        <div class="campo">
            <label for="buscar">Buscar en anuladas</label>
            <input id="buscar" name="buscar" type="search" value="{{ request('buscar') }}" placeholder="Número o cliente">
        </div>
        <div class="filtros__botones">
            <button type="submit" class="btn btn--primario">Buscar</button>
            <a href="{{ route('panel.cotizaciones.papelera') }}" class="btn btn--borde">Limpiar</a>
        </div>
    </form>

    @if ($cotizaciones->isEmpty())
        <div class="tarjeta vacio"><p>{{ request()->filled('buscar') ? 'No hay cotizaciones anuladas con ese criterio.' : 'No hay cotizaciones anuladas.' }}</p></div>
    @else
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead>
                    <tr><th>Número</th><th>Cliente</th><th>Total</th><th>Anulada por</th><th>Fecha</th><th><span class="sr-only">Acciones</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($cotizaciones as $cotizacion)
                        <tr>
                            <td><strong>{{ $cotizacion->numero }}</strong></td>
                            <td>{{ $cotizacion->nombreCliente() }}</td>
                            <td class="precio">@lempiras($cotizacion->total)</td>
                            <td>{{ $cotizacion->eliminador?->name ?? '—' }}</td>
                            <td>{{ $cotizacion->deleted_at->format('d/m/Y H:i') }}</td>
                            <td class="tabla__acciones">
                                <form method="POST" action="{{ route('panel.cotizaciones.restaurar', $cotizacion->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn--primario btn--chico">Restaurar</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $cotizaciones->links('partials.paginacion') }}
    @endif
@endsection
