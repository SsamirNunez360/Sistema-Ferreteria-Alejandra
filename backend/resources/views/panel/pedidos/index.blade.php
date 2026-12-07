@extends('layouts.panel')

@section('titulo', 'Pedidos en línea')

@section('panel')
    <div class="cabecera">
        <div>
            <h2>Pedidos en línea</h2>
            <span class="ayuda">Los pedidos recibidos apartan existencia {{ config('tienda.pedido_reserva_horas') }} horas; si nadie los confirma, se cancelan solos.</span>
        </div>
        @if (auth()->user()->tieneRol('admin'))
            <div class="cabecera__acciones">
                <a href="{{ route('panel.pedidos.papelera') }}" class="btn btn--borde">Papelera</a>
            </div>
        @endif
    </div>

    {{-- Resumen de lo que hay que atender; cada cifra filtra la lista. --}}
    <div class="conteo-pedidos">
        @foreach (\App\Models\Pedido::ABIERTOS as $estado)
            <a href="{{ route('panel.pedidos.index', ['estado' => $estado]) }}" @class(['conteo-pedidos__item', 'conteo-pedidos__item--activo' => request('estado') === $estado])>
                <strong>{{ $conteo[$estado] ?? 0 }}</strong>
                <span>{{ \App\Models\Pedido::ESTADOS[$estado] }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('panel.pedidos.index') }}" class="filtros" role="search">
        <div class="campo">
            <label for="buscar">Buscar</label>
            <input id="buscar" name="buscar" type="search" value="{{ request('buscar') }}" placeholder="Número, nombre o teléfono" maxlength="80">
        </div>
        <div class="campo">
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="">Todos</option>
                @foreach (\App\Models\Pedido::ESTADOS as $valor => $texto)
                    <option value="{{ $valor }}" @selected(request('estado') === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div class="campo">
            <label for="desde">Desde</label>
            <input id="desde" name="desde" type="date" value="{{ request('desde') }}">
        </div>
        <div class="campo">
            <label for="hasta">Hasta</label>
            <input id="hasta" name="hasta" type="date" value="{{ request('hasta') }}" @error('hasta') aria-invalid="true" @enderror>
            @error('hasta') <span class="campo__error">{{ $message }}</span> @enderror
        </div>
        <div class="filtros__botones">
            <button type="submit" class="btn btn--primario">Buscar</button>
            <a href="{{ route('panel.pedidos.index') }}" class="btn btn--borde">Limpiar</a>
        </div>
    </form>

    @if ($pedidos->isEmpty())
        <div class="tarjeta vacio">
            @if ($filtrando)
                <p>No hay pedidos con esos criterios.</p>
                <a href="{{ route('panel.pedidos.index') }}" class="btn btn--borde">Limpiar filtros</a>
            @else
                <p>Todavía no han llegado pedidos de la tienda en línea.</p>
                <a href="{{ route('inicio') }}" class="btn btn--borde" target="_blank" rel="noopener">Abrir la tienda</a>
            @endif
        </div>
    @else
        <p class="resumen">Mostrando {{ $pedidos->firstItem() }}–{{ $pedidos->lastItem() }} de {{ $pedidos->total() }} pedidos. Primero los que faltan por atender.</p>
        <div class="tabla-contenedor">
            <table class="tabla">
                <caption class="sr-only">Pedidos en línea</caption>
                <thead>
                    <tr>
                        <th scope="col">Número</th>
                        <th scope="col">Recibido</th>
                        <th scope="col">Cliente</th>
                        <th scope="col">Teléfono</th>
                        <th scope="col">Productos</th>
                        <th scope="col">Total</th>
                        <th scope="col">Estado</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pedidos as $pedido)
                        <tr>
                            <td><strong>{{ $pedido->numero }}</strong></td>
                            <td>{{ $pedido->created_at->format('d/m/Y g:i a') }}<br><span class="ayuda">{{ $pedido->created_at->diffForHumans() }}</span></td>
                            <td>{{ $pedido->cliente_nombre }}</td>
                            <td><a href="tel:{{ $pedido->cliente_telefono }}">{{ $pedido->telefonoLegible() }}</a></td>
                            <td>{{ $pedido->detalles_count }}</td>
                            <td class="precio">@lempiras($pedido->total)</td>
                            <td>@include('panel.pedidos._estado')</td>
                            <td>
                                <div class="tabla__acciones">
                                    <a href="{{ route('panel.pedidos.show', $pedido) }}" @class(['btn btn--chico', 'btn--primario' => $pedido->abierto(), 'btn--borde' => ! $pedido->abierto()])>
                                        {{ $pedido->abierto() ? 'Atender' : 'Ver' }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $pedidos->links('partials.paginacion') }}
    @endif
@endsection
