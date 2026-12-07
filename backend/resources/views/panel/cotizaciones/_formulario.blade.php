{{-- Campos de crear y editar. Las líneas las arma public/js/cotizacion.js; el servidor recalcula precios y totales. --}}
@php
    $lineas = old('productos', $cotizacion->detalles->map(fn ($d) => ['producto_id' => $d->producto_id, 'cantidad' => (float) $d->cantidad])->all());
@endphp
@if ($errors->any())
    <div class="alerta alerta--error" role="alert">
        Revise la cotización:
        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<fieldset class="bloque">
    <legend>Cliente</legend>
    <div class="rejilla">
        @if ($clientes->isNotEmpty())
            <div class="campo">
                <label for="cliente_id">Cliente registrado</label>
                <select id="cliente_id" name="cliente_id">
                    <option value="">No registrado</option>
                    @foreach ($clientes as $cliente)
                        <option value="{{ $cliente->id }}" @selected(old('cliente_id', $cotizacion->cliente_id) == $cliente->id)>{{ $cliente->nombre }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="campo" @if ($clientes->isNotEmpty()) style="grid-column: span 2" @else style="grid-column: span 3" @endif>
            <label for="cliente_nombre">Nombre del cliente @if ($clientes->isEmpty())*@endif</label>
            <input id="cliente_nombre" name="cliente_nombre" value="{{ old('cliente_nombre', $cotizacion->cliente_nombre) }}" maxlength="120"
                   placeholder="Ej.: Juan Pérez, Constructora El Roble" @error('cliente_nombre') aria-invalid="true" @enderror>
            @error('cliente_nombre') <span class="campo__error">{{ $message }}</span> @enderror
        </div>
    </div>
</fieldset>

<fieldset class="bloque">
    <legend>Productos</legend>
    <div class="campo">
        <label for="buscar-producto">Agregar producto</label>
        <input id="buscar-producto" list="lista-productos" placeholder="Escriba código o nombre y elija de la lista" autocomplete="off" data-buscador>
        <datalist id="lista-productos">
            @foreach ($productos as $p)
                <option value="{{ $p['codigo'] }} · {{ $p['nombre'] }}"></option>
            @endforeach
        </datalist>
        <span class="ayuda">Se usa el precio actual de cada producto, con ISV incluido. La cotización no aparta existencia.</span>
    </div>

    <div class="tabla-contenedor">
        <table class="tabla lineas">
            <caption class="sr-only">Productos cotizados</caption>
            <thead>
                <tr>
                    <th scope="col">Producto</th>
                    <th scope="col">Disponible hoy</th>
                    <th scope="col">Precio</th>
                    <th scope="col">Cantidad</th>
                    <th scope="col">Subtotal</th>
                    <th scope="col"><span class="sr-only">Quitar</span></th>
                </tr>
            </thead>
            <tbody data-lineas></tbody>
        </table>
        <p class="lineas__vacio" data-vacio>Todavía no hay productos. Búsquelos arriba por código o nombre.</p>
    </div>
    @error('productos') <span class="campo__error">{{ $message }}</span> @enderror
</fieldset>

<div class="cotizacion-pie">
    <fieldset class="bloque">
        <legend>Condiciones</legend>
        <div class="rejilla rejilla--2">
            <div class="campo">
                <label for="vigencia_dias">Vigencia</label>
                <select id="vigencia_dias" name="vigencia_dias">
                    @foreach (\App\Models\Cotizacion::VIGENCIAS as $dias)
                        <option value="{{ $dias }}" @selected((int) old('vigencia_dias', $cotizacion->vigencia_dias) === $dias)>{{ $dias }} días</option>
                    @endforeach
                </select>
            </div>
            <div class="campo">
                <label for="descuento">Descuento (L)</label>
                <input id="descuento" name="descuento" type="number" min="0" step="0.01" inputmode="decimal"
                       value="{{ old('descuento', (float) $cotizacion->descuento) }}" data-descuento @error('descuento') aria-invalid="true" @enderror>
                @error('descuento') <span class="campo__error">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="campo">
            <label for="notas">Notas para el cliente</label>
            <textarea id="notas" name="notas" rows="3" maxlength="500" placeholder="Ej.: Precios sujetos a existencia. Entrega en tienda.">{{ old('notas', $cotizacion->notas) }}</textarea>
        </div>
    </fieldset>

    <dl class="totales" aria-live="polite">
        <dt>Subtotal</dt><dd data-subtotal>L 0.00</dd>
        <dt>Descuento</dt><dd data-total-descuento>L 0.00</dd>
        <dt>Importe gravado {{ \App\Support\Isv::tasa() }} %</dt><dd data-gravado>L 0.00</dd>
        <dt>ISV {{ \App\Support\Isv::tasa() }} %</dt><dd data-isv>L 0.00</dd>
        <dt class="totales__total">Total</dt><dd class="totales__total" data-total>L 0.00</dd>
    </dl>
</div>

<script type="application/json" id="catalogo-cotizacion">@json(['productos' => $productos, 'lineas' => array_values($lineas), 'isv' => \App\Support\Isv::tasa()])</script>
