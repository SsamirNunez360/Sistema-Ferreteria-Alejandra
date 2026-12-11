@extends('layouts.panel')

@section('titulo', 'Nueva venta')

@section('panel')
    <div class="cabecera">
        <div>
            <h2>{{ $origen ? 'Cobrar '.$origen->numero : 'Nueva venta' }}</h2>
            @if ($origen)<span class="ayuda">{{ $origen instanceof \App\Models\Pedido ? $origen->cliente_nombre : $origen->nombreCliente() }}</span>@endif
        </div>
        <a href="{{ route('panel.ventas.index') }}" class="btn btn--borde">Ver ventas</a>
    </div>

    @if ($errors->any())
        <div class="alerta alerta--error" role="alert">
            <strong>Revise los datos de la venta</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('panel.ventas.store') }}" class="tarjeta" data-venta>
        @csrf
        @if ($origen)
            <input type="hidden" name="{{ $origen instanceof \App\Models\Pedido ? 'pedido_id' : 'cotizacion_id' }}" value="{{ $origen->id }}">
        @endif

        <fieldset class="bloque">
            <legend>Productos</legend>
            @unless ($origen)
                <noscript><p class="alerta alerta--aviso">Active JavaScript para seleccionar productos en una venta de mostrador.</p></noscript>
                <div class="campo">
                    <label for="buscar-producto">Buscar por código, código de barras o nombre</label>
                    <input id="buscar-producto" type="search" list="productos-venta" autocomplete="off">
                    <datalist id="productos-venta">
                        @foreach ($productos as $p)
                            <option value="{{ $p['codigo'] }} · {{ $p['nombre'] }}" label="{{ $p['barras'] }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <button type="button" class="btn btn--borde" data-agregar>Agregar producto</button>
                <p class="ayuda" data-estado-producto role="status"></p>
            @endunless
            <div class="tabla-contenedor">
                <table class="tabla lineas">
                    <caption class="sr-only">Productos de la venta</caption>
                    <thead><tr>
                        <th scope="col">Producto</th>
                        <th scope="col" class="num">Cantidad</th>
                        <th scope="col" class="num">Precio</th>
                        <th scope="col" class="num">Subtotal</th>
                        @unless ($origen)<th scope="col"><span class="sr-only">Quitar producto</span></th>@endunless
                    </tr></thead>
                    <tbody data-lineas>
                        @if ($origen)
                            @foreach ($origen->detalles as $linea)
                                <tr>
                                    <th scope="row">{{ $linea->producto?->nombre }}</th>
                                    <td class="num">@cantidad($linea->cantidad)</td>
                                    <td class="num">@lempiras($linea->precio_unitario)</td>
                                    <td class="num">@lempiras($linea->subtotal)</td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </fieldset>

        <div class="cotizacion-pie">
            <fieldset class="bloque">
                <legend>Cobro</legend>
                <div class="campo">
                    <label for="cliente_id">Cliente registrado</label>
                    <select name="cliente_id" id="cliente_id">
                        <option value="">{{ $origen?->cliente_id ? 'Cliente del documento' : 'Consumidor final' }}</option>
                        @foreach ($clientes as $cliente)
                            <option value="{{ $cliente->id }}" @selected(old('cliente_id', $origen?->cliente_id) == $cliente->id)>
                                {{ $cliente->nombre }} · Crédito disponible L {{ number_format($cliente->creditoDisponible(), 2) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="rejilla rejilla--2">
                    <div class="campo">
                        <label for="forma_pago">Forma de pago</label>
                        <select id="forma_pago" name="forma_pago" data-forma-pago>
                            @foreach (\App\Models\Venta::FORMAS_PAGO as $valor => $texto)
                                <option value="{{ $valor }}" @selected(old('forma_pago', 'contado') === $valor)>{{ $texto }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="campo" data-campo-efectivo>
                        <label for="efectivo_recibido">Efectivo recibido (L)</label>
                        <input id="efectivo_recibido" name="efectivo_recibido" type="number" inputmode="decimal" min="0" step="0.01" value="{{ old('efectivo_recibido') }}" data-efectivo>
                    </div>
                    @unless ($origen)
                        <div class="campo">
                            <label for="descuento">Descuento (L)</label>
                            <input id="descuento" name="descuento" type="number" inputmode="decimal" min="0" step="0.01" value="{{ old('descuento', 0) }}" data-descuento>
                        </div>
                    @endunless
                </div>
            </fieldset>
            <dl class="totales" aria-live="polite">
                <dt class="totales__total">Total con ISV</dt>
                <dd class="totales__total" data-total>@lempiras($origen?->total ?? 0)</dd>
                <dt data-cambio-etiqueta>Cambio</dt><dd data-cambio>—</dd>
            </dl>
        </div>

        <div class="form-acciones">
            <button type="submit" class="btn btn--primario" data-cobrar>Registrar venta</button>
            <a href="{{ route('panel.ventas.index') }}" class="btn btn--borde">Cancelar</a>
        </div>
    </form>

    @php
        $datosVenta = ['productos' => $productos, 'lineas' => old('productos', []), 'totalOrigen' => $origen?->total];
    @endphp
    <script type="application/json" id="datos-venta">@json($datosVenta)</script>
@endsection

@push('scripts')
    <script src="{{ asset('js/venta.js') }}" defer></script>
@endpush
