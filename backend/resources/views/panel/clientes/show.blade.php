@extends('layouts.panel')

@section('titulo', $cliente->nombre)

@section('panel')
    @php
        $telefono = strlen((string) $cliente->telefono) === 8 ? '504'.$cliente->telefono : '';
        $mensaje = (float) $cliente->saldo > 0
            ? "Hola {$cliente->nombre}, le saluda ".config('tienda.nombre').'. Le recordamos que su saldo pendiente es de L '.number_format((float) $cliente->saldo, 2).'. ¡Gracias por su preferencia!'
            : "Hola {$cliente->nombre}, le saluda ".config('tienda.nombre').'.';
    @endphp

    <div class="cabecera">
        <div>
            <h2>{{ $cliente->nombre }}</h2>
            <span class="ayuda">
                @if ($cliente->activo) Cliente activo @else <span class="etiqueta etiqueta--error">Inactivo: no puede comprar</span> @endif
            </span>
        </div>
        <div class="cabecera__acciones">
            <a href="{{ route('panel.clientes.index') }}" class="btn btn--borde">← Volver</a>
            <a href="{{ route('panel.clientes.estado-cuenta', $cliente) }}" class="btn btn--borde">Estado de cuenta (PDF)</a>
            @if ($telefono)
                <a href="https://wa.me/{{ $telefono }}?text={{ rawurlencode($mensaje) }}" class="btn btn--whatsapp" target="_blank" rel="noopener">WhatsApp</a>
            @endif
            <a href="{{ route('panel.clientes.edit', $cliente) }}" class="btn btn--primario">Editar</a>
        </div>
    </div>

    <div class="ficha-cliente">
        <div class="tarjeta">
            <h3>Datos</h3>
            <dl class="datos">
                <dt>DNI / RTN</dt><dd>{{ $cliente->identidadLegible() ?? '—' }}</dd>
                <dt>Teléfono</dt><dd>@if ($cliente->telefonoLegible())<a href="tel:{{ $cliente->telefono }}">{{ $cliente->telefonoLegible() }}</a>@else — @endif</dd>
                <dt>Dirección</dt><dd>{{ $cliente->direccion ?? '—' }}</dd>
            </dl>
        </div>

        <div class="tarjeta credito">
            <h3>Crédito</h3>
            @if ($cliente->tieneCredito())
                <dl class="credito__cifras">
                    <div><dt>Saldo pendiente</dt><dd @class(['credito__saldo', 'texto-error' => (float) $cliente->saldo > 0])>@lempiras($cliente->saldo)</dd></div>
                    <div><dt>Disponible</dt><dd>@lempiras($cliente->creditoDisponible())</dd></div>
                    <div><dt>Límite</dt><dd>@lempiras($cliente->limite_credito)</dd></div>
                </dl>
                @include('panel.clientes._uso')
            @else
                <p class="ayuda">Este cliente compra solo al contado.@if (auth()->user()->tieneRol('admin')) Para darle crédito, asígnele un límite en <a href="{{ route('panel.clientes.edit', $cliente) }}">Editar</a>.@endif</p>
                @if ((float) $cliente->saldo > 0)
                    <p><strong>Saldo pendiente: <span class="texto-error">@lempiras($cliente->saldo)</span></strong></p>
                @endif
            @endif
        </div>
    </div>

    @if ((float) $cliente->saldo > 0)
        <form method="POST" action="{{ route('panel.clientes.abonar', $cliente) }}" class="tarjeta abono" novalidate>
            @csrf
            <div>
                <h3>Registrar abono</h3>
                <p class="ayuda">Se aplica primero a la compra más antigua. Puede pagar una parte o todo el saldo.</p>
            </div>
            <div class="campo">
                <label for="monto">Monto (L)</label>
                <input id="monto" name="monto" type="number" step="0.01" min="0.01" max="{{ (float) $cliente->saldo }}" value="{{ old('monto') }}" required inputmode="decimal" @error('monto') aria-invalid="true" @enderror>
                @error('monto') <span class="campo__error">{{ $message }}</span> @enderror
            </div>
            <div class="campo">
                <label for="nota">Nota <small>(opcional)</small></label>
                <input id="nota" name="nota" value="{{ old('nota') }}" maxlength="200" placeholder="Ej.: pagó en efectivo">
            </div>
            <button type="submit" class="btn btn--primario">Registrar abono</button>
        </form>
    @endif

    <h3 class="seccion-titulo">Compras al crédito</h3>
    @if ($ventasCredito->isEmpty())
        <div class="tarjeta vacio"><p>No tiene compras al crédito. Se registran en Ventas (POS) eligiendo «Crédito» como forma de pago.</p></div>
    @else
        <div class="tabla-contenedor">
            <table class="tabla lineas">
                <caption class="sr-only">Compras al crédito</caption>
                <thead>
                    <tr><th scope="col">Venta</th><th scope="col">Fecha</th><th scope="col" class="num">Total</th><th scope="col" class="num">Abonado</th><th scope="col" class="num">Pendiente</th><th scope="col">Estado</th></tr>
                </thead>
                <tbody>
                    @foreach ($ventasCredito as $venta)
                        <tr>
                            <td><strong>{{ $venta->numero }}</strong></td>
                            <td>{{ $venta->fecha->format('d/m/Y') }}</td>
                            <td class="num precio">@lempiras($venta->total)</td>
                            <td class="num precio">@lempiras($venta->pagado)</td>
                            <td class="num precio">@if ($venta->pendiente() > 0)<strong>@lempiras($venta->pendiente())</strong>@else — @endif</td>
                            <td><span @class(['etiqueta', 'etiqueta--exito' => $venta->estado === 'pagada', 'etiqueta--aviso' => $venta->estado === 'pendiente'])>{{ \App\Models\Venta::ESTADOS[$venta->estado] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr><th colspan="2" scope="row" class="num">Totales</th><td class="num precio">@lempiras($totalComprado)</td><td class="num precio">@lempiras($totalAbonado)</td><td class="num precio"><strong>@lempiras($cliente->saldo)</strong></td><td></td></tr>
                </tfoot>
            </table>
        </div>
    @endif

    @if ($abonos->isNotEmpty())
        <h3 class="seccion-titulo">Abonos recibidos</h3>
        <div class="tabla-contenedor">
            <table class="tabla">
                <caption class="sr-only">Abonos recibidos</caption>
                <thead><tr><th scope="col">Fecha</th><th scope="col">Venta</th><th scope="col" class="num">Monto</th><th scope="col">Nota</th><th scope="col">Recibido por</th></tr></thead>
                <tbody>
                    @foreach ($abonos as $abono)
                        <tr>
                            <td>{{ $abono->fecha->format('d/m/Y') }}</td>
                            <td>{{ $ventasCredito->firstWhere('id', $abono->venta_id)?->numero }}</td>
                            <td class="num precio">@lempiras($abono->monto)</td>
                            <td>{{ $abono->nota ?? '—' }}</td>
                            <td>{{ $abono->usuario?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($cotizaciones->isNotEmpty())
        <h3 class="seccion-titulo">Cotizaciones recientes</h3>
        <ul class="lista-simple">
            @foreach ($cotizaciones as $cotizacion)
                <li>
                    <a href="{{ route('panel.cotizaciones.show', $cotizacion) }}">{{ $cotizacion->numero }}</a>
                    del {{ $cotizacion->fecha->format('d/m/Y') }} por @lempiras($cotizacion->total)
                    @include('panel.cotizaciones._estado')
                </li>
            @endforeach
        </ul>
    @endif

    <div class="auditoria auditoria--acciones">
        <p>
            Registrado por {{ $cliente->creador?->name ?? '—' }} el {{ $cliente->created_at?->format('d/m/Y H:i') }}
            @if ($cliente->updated_by)
                <br>Última edición por {{ $cliente->editor?->name }} el {{ $cliente->updated_at?->format('d/m/Y H:i') }}
            @endif
        </p>
        @if (auth()->user()->tieneRol('admin') && (float) $cliente->saldo <= 0)
            <form method="POST" action="{{ route('panel.clientes.destroy', $cliente) }}" data-confirmar="¿Enviar a «{{ $cliente->nombre }}» a la papelera? Sus compras y cotizaciones se conservan.">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn--borde btn--chico">Enviar a la papelera</button>
            </form>
        @endif
    </div>
@endsection
