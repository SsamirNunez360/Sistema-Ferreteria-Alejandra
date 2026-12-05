@extends('layouts.panel')

@section('titulo', 'Categorías')

@section('panel')
    <div class="cabecera">
        <div>
            <h2>Categorías</h2>
            <span class="ayuda">Agrupan los productos en la tienda en línea.</span>
        </div>
        <div class="cabecera__acciones">
            <a href="{{ route('panel.productos.index') }}" class="btn btn--borde">← Productos</a>
            <a href="{{ route('panel.categorias.papelera') }}" class="btn btn--borde">Papelera</a>
        </div>
    </div>

    {{-- Crear o editar en la misma página (?editar=id). --}}
    <form method="POST" class="tarjeta filtros" style="grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) auto auto; margin-bottom: 1.5rem"
        action="{{ $editando ? route('panel.categorias.update', $editando) : route('panel.categorias.store') }}" novalidate>
        @csrf
        @if ($editando) @method('PUT') @endif
        <div class="campo">
            <label for="nombre">{{ $editando ? 'Editar categoría' : 'Nueva categoría' }} *</label>
            <input id="nombre" name="nombre" value="{{ old('nombre', $editando?->nombre) }}" required maxlength="60" @error('nombre') aria-invalid="true" @enderror>
            @error('nombre') <span class="campo__error">{{ $message }}</span> @enderror
        </div>
        <div class="campo">
            <label for="orden">Orden en la tienda</label>
            <input id="orden" name="orden" type="number" min="0" max="999" value="{{ old('orden', $editando?->orden ?? 0) }}">
        </div>
        <label class="casilla" style="margin: 0 0 0.7rem">
            <input type="hidden" name="visible" value="0">
            <input type="checkbox" name="visible" value="1" @checked(old('visible', $editando?->visible ?? true))> Visible
        </label>
        <div class="filtros__botones">
            <button type="submit" class="btn btn--primario">{{ $editando ? 'Guardar' : 'Agregar' }}</button>
            @if ($editando) <a href="{{ route('panel.categorias.index') }}" class="btn btn--borde">Cancelar</a> @endif
        </div>
    </form>

    <form method="GET" class="filtros" role="search" style="grid-template-columns: 1fr auto">
        <div class="campo">
            <label for="buscar">Buscar</label>
            <input id="buscar" name="buscar" type="search" value="{{ request('buscar') }}" placeholder="Nombre">
        </div>
        <div class="filtros__botones">
            <button type="submit" class="btn btn--primario">Buscar</button>
            <a href="{{ route('panel.categorias.index') }}" class="btn btn--borde">Limpiar</a>
        </div>
    </form>

    @if ($categorias->isEmpty())
        <div class="tarjeta vacio"><p>{{ request()->filled('buscar') ? 'No hay categorías con ese nombre.' : 'Todavía no hay categorías.' }}</p></div>
    @else
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead><tr><th>Orden</th><th>Categoría</th><th>Productos</th><th>En la tienda</th><th><span class="sr-only">Acciones</span></th></tr></thead>
                <tbody>
                    @foreach ($categorias as $categoria)
                        <tr>
                            <td>{{ $categoria->orden }}</td>
                            <td><strong>{{ $categoria->nombre }}</strong></td>
                            <td><a href="{{ route('panel.productos.index', ['categoria_id' => $categoria->id]) }}">{{ $categoria->productos_count }}</a></td>
                            <td><span class="etiqueta">{{ $categoria->visible ? 'Visible' : 'Oculta' }}</span></td>
                            <td>
                                <div class="tabla__acciones">
                                    <a href="{{ route('panel.categorias.index', ['editar' => $categoria->id]) }}" class="btn btn--primario btn--chico">Editar</a>
                                    @include('partials.eliminar', ['accion' => route('panel.categorias.destroy', $categoria), 'nombre' => $categoria->nombre])
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $categorias->links('partials.paginacion') }}
    @endif
@endsection
