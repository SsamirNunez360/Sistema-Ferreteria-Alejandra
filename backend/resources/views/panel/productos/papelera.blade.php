@extends('layouts.panel')

@section('titulo', 'Papelera de productos')

@section('panel')
    <div class="cabecera">
        <h2>Papelera de productos</h2>
        <a href="{{ route('panel.productos.index') }}" class="btn btn--borde">← Volver a productos</a>
    </div>

    <form method="GET" class="filtros" role="search" style="grid-template-columns: 1fr auto">
        <div class="campo">
            <label for="buscar">Buscar en la papelera</label>
            <input id="buscar" name="buscar" type="search" value="{{ request('buscar') }}" placeholder="Código, nombre o marca">
        </div>
        <div class="filtros__botones">
            <button type="submit" class="btn btn--primario">Buscar</button>
            <a href="{{ route('panel.productos.papelera') }}" class="btn btn--borde">Limpiar</a>
        </div>
    </form>

    @if ($productos->isEmpty())
        <div class="tarjeta vacio"><p>{{ request()->filled('buscar') ? 'No hay productos eliminados con ese criterio.' : 'La papelera está vacía.' }}</p></div>
    @else
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead>
                    <tr><th>Código</th><th>Producto</th><th>Eliminado por</th><th>Fecha</th><th><span class="sr-only">Acciones</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($productos as $producto)
                        <tr>
                            <td>{{ $producto->codigo }}</td>
                            <td><strong>{{ $producto->nombre }}</strong><br><span class="ayuda">{{ $producto->categoria?->nombre }}</span></td>
                            <td>{{ $producto->eliminador?->name ?? '—' }}</td>
                            <td>{{ $producto->deleted_at->format('d/m/Y H:i') }}</td>
                            <td class="tabla__acciones">
                                <form method="POST" action="{{ route('panel.productos.restaurar', $producto->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn--primario btn--chico">Restaurar</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $productos->links('partials.paginacion') }}
    @endif
@endsection
