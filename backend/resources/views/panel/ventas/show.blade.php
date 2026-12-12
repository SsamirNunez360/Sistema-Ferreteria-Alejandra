@extends('layouts.panel')

@section('titulo', 'Venta '.$venta->numero)

@section('panel')
    @if (session('estado'))
        <p class="alerta alerta--exito" role="status">{{ session('estado') }}</p>
    @endif
    @if ($errors->any())
        <p class="alerta alerta--error" role="alert">{{ $errors->first() }}</p>
    @endif
    <div class="cabecera">
        <h2>Venta {{ $venta->numero }}</h2>
        <div class="cabecera__acciones">
            <a href="{{ route('panel.ventas.index') }}" class="btn btn--borde">Ver ventas</a>
            <a href="{{ route('panel.ventas.imprimir', $venta) }}" class="btn btn--primario">Imprimir comprobante</a>
            <a href="{{ route('panel.ventas.pdf', $venta) }}" class="btn btn--borde">Descargar PDF</a>
            @if (auth()->user()->tieneRol('admin'))
                <form method="POST" action="{{ route('panel.ventas.destroy', $venta) }}"
                      data-confirmar="¿Anular {{ $venta->numero }}? Las unidades volverán al inventario y se retirará el saldo pendiente, si corresponde.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn--peligro">Anular venta</button>
                </form>
            @endif
        </div>
    </div>

    <div class="tarjeta">
        <dl class="datos datos--columnas">
            <dt>Cliente</dt><dd>{{ $venta->nombreCliente() }}</dd>
            <dt>Fecha</dt><dd>{{ $venta->fecha->format('d/m/Y H:i') }}</dd>
            <dt>Forma de pago</dt><dd>{{ \App\Models\Venta::FORMAS_PAGO[$venta->forma_pago] }}</dd>
            <dt>Estado</dt><dd>{{ \App\Models\Venta::ESTADOS[$venta->estado] }}</dd>
            <dt>Vendedor</dt><dd>{{ $venta->creador?->name ?? '—' }}</dd>
            @if ($venta->pedido && ! $venta->pedido->trashed())
                <dt>Pedido</dt><dd><a href="{{ route('panel.pedidos.show', $venta->pedido) }}">{{ $venta->pedido->numero }}</a></dd>
            @elseif ($venta->cotizacion && ! $venta->cotizacion->trashed())
                <dt>Cotización</dt><dd><a href="{{ route('panel.cotizaciones.show', $venta->cotizacion) }}">{{ $venta->cotizacion->numero }}</a></dd>
            @endif
        </dl>
    </div>

    @include('panel.ventas._detalle')
@endsection
