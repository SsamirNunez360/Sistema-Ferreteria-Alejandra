@extends('layouts.panel')

@section('titulo', 'Clientes y crédito')

@section('panel')
    <div class="cabecera">
        <h2>Clientes y crédito</h2>
        <div class="cabecera__acciones">
            @if (auth()->user()->tieneRol('admin'))
                <a href="{{ route('panel.clientes.papelera') }}" class="btn btn--borde">Papelera</a>
            @endif
            <a href="{{ route('panel.clientes.create') }}" class="btn btn--primario">+ Nuevo cliente</a>
        </div>
    </div>

    <div class="conteo-pedidos conteo-pedidos--dos">
        <a href="{{ route('panel.clientes.index', ['credito' => 'con_saldo']) }}" @class(['conteo-pedidos__item', 'conteo-pedidos__item--activo' => request('credito') === 'con_saldo'])>
            <strong>@lempiras($porCobrar)</strong><span>por cobrar</span>
        </a>
        <a href="{{ route('panel.clientes.index', ['credito' => 'con_saldo']) }}" class="conteo-pedidos__item">
            <strong>{{ $conSaldo }}</strong><span>{{ $conSaldo === 1 ? 'cliente con saldo' : 'clientes con saldo' }}</span>
        </a>
    </div>

    <form method="GET" action="{{ route('panel.clientes.index') }}" class="filtros filtros--tres" role="search">
        <div class="campo">
            <label for="buscar">Buscar</label>
            <input id="buscar" name="buscar" type="search" value="{{ request('buscar') }}" placeholder="Nombre, DNI/RTN o teléfono" maxlength="80">
        </div>
        <div class="campo">
            <label for="credito">Crédito</label>
            <select id="credito" name="credito">
                <option value="">Todos</option>
                <option value="con_saldo" @selected(request('credito') === 'con_saldo')>Con saldo pendiente</option>
                <option value="al_dia" @selected(request('credito') === 'al_dia')>Con crédito, al día</option>
                <option value="contado" @selected(request('credito') === 'contado')>Solo contado</option>
            </select>
        </div>
        <div class="campo">
            <label for="activo">Estado</label>
            <select id="activo" name="activo">
                <option value="">Todos</option>
                <option value="1" @selected(request('activo') === '1')>Activos</option>
                <option value="0" @selected(request('activo') === '0')>Inactivos</option>
            </select>
        </div>
        <div class="filtros__botones">
            <button type="submit" class="btn btn--primario">Buscar</button>
            <a href="{{ route('panel.clientes.index') }}" class="btn btn--borde">Limpiar</a>
        </div>
    </form>

    @if ($clientes->isEmpty())
        <div class="tarjeta vacio">
            @if ($filtrando)
                <p>No hay clientes con esos criterios.</p>
                <a href="{{ route('panel.clientes.index') }}" class="btn btn--borde">Limpiar filtros</a>
            @else
                <p>Todavía no hay clientes registrados.</p>
                <a href="{{ route('panel.clientes.create') }}" class="btn btn--primario">Registrar el primero</a>
            @endif
        </div>
    @else
        <p class="resumen">Mostrando {{ $clientes->firstItem() }}–{{ $clientes->lastItem() }} de {{ $clientes->total() }} clientes. Primero los que deben.</p>
        <div class="tabla-contenedor">
            <table class="tabla">
                <caption class="sr-only">Clientes</caption>
                <thead>
                    <tr>
                        <th scope="col">Cliente</th>
                        <th scope="col">DNI / RTN</th>
                        <th scope="col">Teléfono</th>
                        <th scope="col" class="num">Límite</th>
                        <th scope="col" class="num">Saldo</th>
                        <th scope="col">Crédito usado</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($clientes as $cliente)
                        <tr>
                            <td>
                                <strong>{{ $cliente->nombre }}</strong>
                                @unless ($cliente->activo) <span class="etiqueta etiqueta--error">Inactivo</span> @endunless
                                @if ($cliente->direccion)<br><span class="ayuda">{{ $cliente->direccion }}</span>@endif
                            </td>
                            <td>{{ $cliente->identidadLegible() ?? '—' }}</td>
                            <td>{{ $cliente->telefonoLegible() ?? '—' }}</td>
                            <td class="num precio">{{ $cliente->tieneCredito() ? 'L '.number_format((float) $cliente->limite_credito, 2) : 'Contado' }}</td>
                            <td class="num precio">@if ((float) $cliente->saldo > 0)<strong>@lempiras($cliente->saldo)</strong>@else — @endif</td>
                            <td>
                                @if ($cliente->tieneCredito())
                                    @include('panel.clientes._uso')
                                @else
                                    <span class="ayuda">Sin crédito</span>
                                @endif
                            </td>
                            <td>
                                <div class="tabla__acciones">
                                    <a href="{{ route('panel.clientes.show', $cliente) }}" class="btn btn--borde btn--chico">Ver cuenta</a>
                                    <a href="{{ route('panel.clientes.edit', $cliente) }}" class="btn btn--primario btn--chico">Editar</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $clientes->links('partials.paginacion') }}
    @endif
@endsection
