@extends('layouts.panel')

@section('titulo', 'Productos')

@section('panel')
    <div class="cabecera">
        <h2>Productos</h2>
        <div class="cabecera__acciones">
            <a href="{{ route('panel.inventario.index') }}" class="btn btn--borde">Kárdex</a>
            @if (auth()->user()->tieneRol('admin'))
                <a href="{{ route('panel.categorias.index') }}" class="btn btn--borde">Categorías</a>
                <a href="{{ route('panel.productos.papelera') }}" class="btn btn--borde">Papelera</a>
                <a href="{{ route('panel.inventario.create') }}" class="btn btn--borde">+ Entrada</a>
                <a href="{{ route('panel.productos.create') }}" class="btn btn--primario">+ Nuevo producto</a>
            @endif
        </div>
    </div>

    @include('panel.productos._filtros')

    @if ($productos->isEmpty())
        <div class="tarjeta vacio">
            @if ($filtrando)
                <p>No se encontraron productos con esos criterios.</p>
                <a href="{{ route('panel.productos.index') }}" class="btn btn--borde">Limpiar filtros</a>
            @else
                <p>Todavía no hay productos registrados.</p>
            @endif
        </div>
    @else
        <p class="resumen">Mostrando {{ $productos->firstItem() }}–{{ $productos->lastItem() }} de {{ $productos->total() }} productos</p>
        @include('panel.productos._tabla')
        {{ $productos->links('partials.paginacion') }}
    @endif
@endsection
