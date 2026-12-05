@extends('layouts.panel')

@section('titulo', 'Kárdex')

@section('panel')
    <div class="cabecera">
        <div>
            <h2>Kárdex{{ $producto ? ': '.$producto->nombre : '' }}</h2>
            <span class="ayuda">Cada cambio de existencia, con quién lo hizo. No se edita ni se borra: un error se corrige con un ajuste.</span>
        </div>
        <div class="cabecera__acciones">
            <a href="{{ route('panel.productos.index') }}" class="btn btn--borde">← Productos</a>
            @if (auth()->user()->tieneRol('admin'))
                <a href="{{ route('panel.inventario.create', array_filter(['producto_id' => $producto?->id])) }}" class="btn btn--primario">+ Entrada</a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('panel.inventario.index') }}" class="filtros" role="search">
        @if ($producto) <input type="hidden" name="producto_id" value="{{ $producto->id }}"> @endif
        <div class="campo">
            <label for="buscar">Producto</label>
            <input id="buscar" name="buscar" type="search" value="{{ request('buscar') }}" placeholder="Código o nombre" @disabled($producto)>
        </div>
        <div class="campo">
            <label for="tipo">Movimiento</label>
            <select id="tipo" name="tipo">
                <option value="">Todos</option>
                @foreach (\App\Models\MovimientoInventario::TIPOS as $valor => $texto)
                    <option value="{{ $valor }}" @selected(request('tipo') === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div class="campo">
            <label for="desde">Desde</label>
            <input id="desde" name="desde" type="date" value="{{ request('desde') }}" @error('desde') aria-invalid="true" @enderror>
        </div>
        <div class="campo">
            <label for="hasta">Hasta</label>
            <input id="hasta" name="hasta" type="date" value="{{ request('hasta') }}" @error('hasta') aria-invalid="true" @enderror>
            @error('hasta') <span class="campo__error">{{ $message }}</span> @enderror
        </div>
        <div class="filtros__botones">
            <button type="submit" class="btn btn--primario">Buscar</button>
            <a href="{{ route('panel.inventario.index', array_filter(['producto_id' => $producto?->id])) }}" class="btn btn--borde">Limpiar</a>
        </div>
    </form>

    @unless ($movimientos->isEmpty())
        <p class="resumen">Mostrando {{ $movimientos->firstItem() }}–{{ $movimientos->lastItem() }} de {{ $movimientos->total() }} movimientos</p>
    @endunless
    @include('panel.inventario._tabla', ['conProducto' => ! $producto])
    {{ $movimientos->links('partials.paginacion') }}
@endsection
