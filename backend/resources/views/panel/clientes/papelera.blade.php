@extends('layouts.panel')

@section('titulo', 'Clientes en la papelera')

@section('panel')
    <div class="cabecera">
        <h2>Clientes en la papelera</h2>
        <a href="{{ route('panel.clientes.index') }}" class="btn btn--borde">← Volver a clientes</a>
    </div>

    <form method="GET" class="filtros" role="search" style="grid-template-columns: 1fr auto">
        <div class="campo">
            <label for="buscar">Buscar en la papelera</label>
            <input id="buscar" name="buscar" type="search" value="{{ request('buscar') }}" placeholder="Nombre, DNI/RTN o teléfono">
        </div>
        <div class="filtros__botones">
            <button type="submit" class="btn btn--primario">Buscar</button>
            <a href="{{ route('panel.clientes.papelera') }}" class="btn btn--borde">Limpiar</a>
        </div>
    </form>

    @if ($clientes->isEmpty())
        <div class="tarjeta vacio"><p>{{ request()->filled('buscar') ? 'No hay clientes en la papelera con ese criterio.' : 'La papelera de clientes está vacía.' }}</p></div>
    @else
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead>
                    <tr><th>Cliente</th><th>DNI / RTN</th><th>Eliminado por</th><th>Fecha</th><th><span class="sr-only">Acciones</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($clientes as $cliente)
                        <tr>
                            <td><strong>{{ $cliente->nombre }}</strong></td>
                            <td>{{ $cliente->identidadLegible() ?? '—' }}</td>
                            <td>{{ $cliente->eliminador?->name ?? '—' }}</td>
                            <td>{{ $cliente->deleted_at->format('d/m/Y H:i') }}</td>
                            <td class="tabla__acciones">
                                <form method="POST" action="{{ route('panel.clientes.restaurar', $cliente->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn--primario btn--chico">Restaurar</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $clientes->links('partials.paginacion') }}
    @endif
@endsection
