@extends('layouts.panel')

@section('titulo', 'Pedido '.$pedido->numero)

@section('panel')
    @php
        $nombre = $pedido->cliente_nombre;
        $mensajes = [
            'recibido' => "Hola {$nombre}, le saluda ".config('tienda.nombre').". Recibimos su pedido {$pedido->numero} por L ".number_format((float) $pedido->total, 2).'. ¿Nos confirma que lo pasará a recoger?',
            'confirmado' => "Hola {$nombre}, su pedido {$pedido->numero} está confirmado. Le avisamos cuando esté listo.",
            'listo' => "Hola {$nombre}, su pedido {$pedido->numero} ya está listo. Puede pasar a recogerlo a ".config('tienda.direccion').'. Total: L '.number_format((float) $pedido->total, 2).'.',
        ];
        $acciones = [
            'confirmado' => ['Confirmar pedido', 'btn--primario', null],
            'listo' => ['Marcar listo para recoger', 'btn--primario', null],
            'cancelado' => ['Cancelar pedido', 'btn--peligro', "¿Cancelar el pedido {$pedido->numero}? La existencia apartada vuelve a estar disponible en la tienda."],
        ];
    @endphp

    <div class="cabecera">
        <div>
            <h2>Pedido {{ $pedido->numero }}</h2>
            <span class="ayuda">{{ $nombre }} · {{ $pedido->telefonoLegible() }}</span>
        </div>
        <div class="cabecera__acciones">
            <a href="{{ route('panel.pedidos.index') }}" class="btn btn--borde">← Volver</a>
            @if (isset($mensajes[$pedido->estado]))
                <a href="https://wa.me/504{{ $pedido->cliente_telefono }}?text={{ rawurlencode($mensajes[$pedido->estado]) }}" class="btn btn--whatsapp" target="_blank" rel="noopener">Escribir por WhatsApp</a>
            @endif
            <a href="tel:{{ $pedido->cliente_telefono }}" class="btn btn--borde">Llamar</a>
        </div>
    </div>

    @if ($pedido->abierto())
        <div class="tarjeta pasos-pedido">
            <div>
                <h3>Siguiente paso</h3>
                <p class="ayuda">
                    @switch($pedido->estado)
                        @case('recibido') Llame o escriba al cliente para confirmar que pasará a recoger. @break
                        @case('confirmado') Prepare los productos y márquelo como listo. @break
                        @case('listo') Registre el cobro para entregar el pedido y descontar la existencia. @break
                    @endswitch
                    La existencia sigue apartada mientras el pedido esté abierto.
                </p>
            </div>
            <div class="cabecera__acciones">
                @if ($pedido->estado === 'listo')
                    <a href="{{ route('panel.ventas.create', ['pedido_id' => $pedido->id]) }}" class="btn btn--primario">Cobrar y entregar</a>
                @endif
                @foreach ($pedido->siguientes() as $siguiente)
                    @php([$texto, $clase, $confirmar] = $acciones[$siguiente])
                    <form method="POST" action="{{ route('panel.pedidos.estado', $pedido) }}" @if ($confirmar) data-confirmar="{{ $confirmar }}" @endif>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="estado" value="{{ $siguiente }}">
                        <button type="submit" class="btn {{ $clase }}">{{ $texto }}</button>
                    </form>
                @endforeach
            </div>
        </div>
    @endif

    <div class="tarjeta">
        <dl class="datos datos--columnas">
            <dt>Estado</dt><dd>@include('panel.pedidos._estado')</dd>
            <dt>Recibido</dt><dd>{{ $pedido->created_at->format('d/m/Y g:i a') }} <span class="ayuda">({{ $pedido->created_at->diffForHumans() }})</span></dd>
            <dt>Cliente</dt><dd>{{ $nombre }}</dd>
            <dt>Teléfono</dt><dd><a href="tel:{{ $pedido->cliente_telefono }}">{{ $pedido->telefonoLegible() }}</a></dd>
        </dl>
    </div>

    <div class="tabla-contenedor" style="margin-top: 1.25rem">
        <table class="tabla lineas">
            <caption class="sr-only">Productos del pedido</caption>
            <thead>
                <tr>
                    <th scope="col">Código</th>
                    <th scope="col">Producto</th>
                    <th scope="col" class="num">Cantidad</th>
                    <th scope="col" class="num">Precio</th>
                    <th scope="col" class="num">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pedido->detalles as $detalle)
                    <tr>
                        <td>{{ $detalle->producto?->codigo }}</td>
                        <td><a href="{{ route('panel.productos.show', $detalle->producto_id) }}">{{ $detalle->producto?->nombre }}</a></td>
                        <td class="num">@cantidad($detalle->cantidad) {{ mb_strtolower(\App\Models\Producto::UNIDADES[$detalle->producto?->unidad] ?? '') }}</td>
                        <td class="num precio">@lempiras($detalle->precio_unitario)</td>
                        <td class="num precio">@lempiras($detalle->subtotal)</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="lineas__total"><th colspan="4" scope="row" class="num">Total (ISV incluido)</th><td class="num precio">@lempiras($pedido->total)</td></tr>
            </tfoot>
        </table>
    </div>

    @if ($pedido->notas)
        <div class="tarjeta" style="margin-top: 1.25rem">
            <h3>Indicaciones del cliente</h3>
            <p>{!! nl2br(e($pedido->notas)) !!}</p>
        </div>
    @endif

    <div class="auditoria auditoria--acciones">
        <p>
            Enviado desde la tienda en línea el {{ $pedido->created_at->format('d/m/Y H:i') }}
            @if ($pedido->updated_by)
                <br>Último cambio por {{ $pedido->editor?->name }} el {{ $pedido->updated_at?->format('d/m/Y H:i') }}
            @endif
        </p>
        @if ($pedido->estado !== 'entregado')
            <form method="POST" action="{{ route('panel.pedidos.destroy', $pedido) }}" data-confirmar="¿Enviar el pedido {{ $pedido->numero }} a la papelera?{{ $pedido->abierto() ? ' Se cancelará y la existencia apartada vuelve a estar disponible.' : '' }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn--borde btn--chico">Enviar a la papelera</button>
            </form>
        @endif
    </div>
@endsection
