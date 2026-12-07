{{-- Tabla de productos y totales de una cotización (detalle en el panel e impresión). --}}
<table class="tabla lineas">
    <caption class="sr-only">Productos cotizados</caption>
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
        @foreach ($cotizacion->detalles as $detalle)
            <tr>
                <td>{{ $detalle->producto?->codigo }}</td>
                <td>{{ $detalle->producto?->nombre }}</td>
                <td class="num">@cantidad($detalle->cantidad) {{ mb_strtolower(\App\Models\Producto::UNIDADES[$detalle->producto?->unidad] ?? '') }}</td>
                <td class="num precio">@lempiras($detalle->precio_unitario)</td>
                <td class="num precio">@lempiras($detalle->subtotal)</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr><th colspan="4" scope="row" class="num">Subtotal</th><td class="num precio">@lempiras($cotizacion->subtotal)</td></tr>
        @if ((float) $cotizacion->descuento > 0)
            <tr><th colspan="4" scope="row" class="num">Descuento</th><td class="num precio">− @lempiras($cotizacion->descuento)</td></tr>
        @endif
        <tr class="lineas__isv"><th colspan="4" scope="row" class="num">Importe gravado {{ (float) $cotizacion->tasa_isv }} %</th><td class="num precio">@lempiras($cotizacion->importe_gravado)</td></tr>
        <tr class="lineas__isv"><th colspan="4" scope="row" class="num">ISV {{ (float) $cotizacion->tasa_isv }} %</th><td class="num precio">@lempiras($cotizacion->isv)</td></tr>
        <tr class="lineas__total"><th colspan="4" scope="row" class="num">Total</th><td class="num precio">@lempiras($cotizacion->total)</td></tr>
    </tfoot>
</table>
