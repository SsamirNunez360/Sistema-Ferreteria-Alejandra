@extends('layouts.panel')

@section('titulo', 'Cotizaciones')

@section('panel')
    <div class="cabecera">
        <h2>Cotizaciones</h2>
        <div class="cabecera__acciones">
            @if (auth()->user()->tieneRol('admin'))
                <a href="{{ route('panel.cotizaciones.papelera') }}" class="btn btn--borde">Anuladas</a>
            @endif
            <a href="{{ route('panel.cotizaciones.create') }}" class="btn btn--primario">+ Nueva cotización</a>
        </div>
    </div>

    {{-- Los criterios viajan en la URL y la paginación los conserva. --}}
    <form method="GET" action="{{ route('panel.cotizaciones.index') }}" class="filtros" role="search">
        <div class="campo">
            <label for="buscar">Buscar</label>
            <input id="buscar" name="buscar" type="search" value="{{ request('buscar') }}" placeholder="Número o cliente" maxlength="80">
        </div>
        <div class="campo">
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="">Todos</option>
                @foreach (['vigente', 'aceptada', 'vencida'] as $estado)
                    <option value="{{ $estado }}" @selected(request('estado') === $estado)>{{ \App\Models\Cotizacion::ESTADOS[$estado] }}</option>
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
            <a href="{{ route('panel.cotizaciones.index') }}" class="btn btn--borde">Limpiar</a>
        </div>
    </form>

    @if ($cotizaciones->isEmpty())
        <div class="tarjeta vacio">
            @if ($filtrando)
                <p>No hay cotizaciones con esos criterios.</p>
                <a href="{{ route('panel.cotizaciones.index') }}" class="btn btn--borde">Limpiar filtros</a>
            @else
                <p>Todavía no hay cotizaciones.</p>
                <a href="{{ route('panel.cotizaciones.create') }}" class="btn btn--primario">Hacer la primera</a>
            @endif
        </div>
    @else
        <p class="resumen">Mostrando {{ $cotizaciones->firstItem() }}–{{ $cotizaciones->lastItem() }} de {{ $cotizaciones->total() }} cotizaciones</p>
        <div class="tabla-contenedor">
            <table class="tabla">
                <caption class="sr-only">Cotizaciones</caption>
                <thead>
                    <tr>
                        <th scope="col">Número</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Cliente</th>
                        <th scope="col">Productos</th>
                        <th scope="col">Total</th>
                        <th scope="col">Vence</th>
                        <th scope="col">Estado</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cotizaciones as $cotizacion)
                        <tr>
                            <td><strong>{{ $cotizacion->numero }}</strong></td>
                            <td>{{ $cotizacion->fecha->format('d/m/Y') }}</td>
                            <td>{{ $cotizacion->nombreCliente() }}</td>
                            <td>{{ $cotizacion->detalles_count }}</td>
                            <td class="precio">@lempiras($cotizacion->total)</td>
                            <td>{{ $cotizacion->vence_el->format('d/m/Y') }}</td>
                            <td>@include('panel.cotizaciones._estado')</td>
                            <td>
                                <div class="tabla__acciones">
                                    <a href="{{ route('panel.cotizaciones.show', $cotizacion) }}" class="btn btn--borde btn--chico">Ver</a>
                                    @if ($cotizacion->editable())
                                        <a href="{{ route('panel.cotizaciones.edit', $cotizacion) }}" class="btn btn--primario btn--chico">Editar</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $cotizaciones->links('partials.paginacion') }}
    @endif
@endsection
