@extends('layouts.panel')

@section('titulo', 'Papelera de categorías')

@section('panel')
    <div class="cabecera">
        <h2>Papelera de categorías</h2>
        <a href="{{ route('panel.categorias.index') }}" class="btn btn--borde">← Volver a categorías</a>
    </div>

    @if ($categorias->isEmpty())
        <div class="tarjeta vacio"><p>La papelera está vacía.</p></div>
    @else
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead><tr><th>Categoría</th><th>Eliminada por</th><th>Fecha</th><th><span class="sr-only">Acciones</span></th></tr></thead>
                <tbody>
                    @foreach ($categorias as $categoria)
                        <tr>
                            <td><strong>{{ $categoria->nombre }}</strong></td>
                            <td>{{ $categoria->eliminador?->name ?? '—' }}</td>
                            <td>{{ $categoria->deleted_at->format('d/m/Y H:i') }}</td>
                            <td class="tabla__acciones">
                                <form method="POST" action="{{ route('panel.categorias.restaurar', $categoria->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn--primario btn--chico">Restaurar</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $categorias->links('partials.paginacion') }}
    @endif
@endsection
