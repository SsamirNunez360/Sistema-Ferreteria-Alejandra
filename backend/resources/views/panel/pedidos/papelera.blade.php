@extends('layouts.panel')

@section('titulo', 'Pedidos en la papelera')

@section('panel')
    <div class="cabecera">
        <h2>Pedidos en la papelera</h2>
        <a href="{{ route('panel.pedidos.index') }}" class="btn btn--borde">← Volver a pedidos</a>
    </div>

    <form method="GET" class="filtros" role="search" style="grid-template-columns: 1fr auto">
        <div class="campo">
            <label for="buscar">Buscar en la papelera</label>
            <input id="buscar" name="buscar" type="search" value="{{ request('buscar') }}" placeholder="Número, nombre o teléfono">
        </div>
        <div class="filtros__botones">
            <button type="submit" class="btn btn--primario">Buscar</button>
            <a href="{{ route('panel.pedidos.papelera') }}" class="btn btn--borde">Limpiar</a>
        </div>
    </form>

    @if ($pedidos->isEmpty())
        <div class="tarjeta vacio"><p>{{ request()->filled('buscar') ? 'No hay pedidos en la papelera con ese criterio.' : 'La papelera de pedidos está vacía.' }}</p></div>
    @else
        <p class="resumen">Al restaurar un pedido vuelve como cancelado: la existencia no se aparta de nuevo.</p>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead>
                    <tr><th>Número</th><th>Cliente</th><th>Total</th><th>Eliminado por</th><th>Fecha</th><th><span class="sr-only">Acciones</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($pedidos as $pedido)
                        <tr>
                            <td><strong>{{ $pedido->numero }}</strong></td>
                            <td>{{ $pedido->cliente_nombre }}</td>
                            <td class="precio">@lempiras($pedido->total)</td>
                            <td>{{ $pedido->eliminador?->name ?? '—' }}</td>
                            <td>{{ $pedido->deleted_at->format('d/m/Y H:i') }}</td>
                            <td class="tabla__acciones">
                                <form method="POST" action="{{ route('panel.pedidos.restaurar', $pedido->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn--primario btn--chico">Restaurar</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $pedidos->links('partials.paginacion') }}
    @endif
@endsection
