<div class="tabla-contenedor">
    <table class="tabla lineas">
        <caption class="sr-only">Productos vendidos</caption>
        <thead><tr>
            <th scope="col">Producto</th>
            <th scope="col" class="num">Cantidad</th>
            <th scope="col" class="num">Precio</th>
            <th scope="col" class="num">Subtotal</th>
        </tr></thead>
        <tbody>
            @foreach ($venta->detalles as $linea)
                <tr>
                    <th scope="row">{{ $linea->producto?->nombre }}</th>
                    <td class="num">@cantidad($linea->cantidad)</td>
                    <td class="num">@lempiras($linea->precio_unitario)</td>
                    <td class="num">@lempiras($linea->subtotal)</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<dl class="totales">
    <dt>Subtotal</dt><dd>@lempiras($venta->subtotal)</dd>
    <dt>Descuento</dt><dd>@lempiras($venta->descuento)</dd>
    <dt>Importe gravado</dt><dd>@lempiras($venta->importe_gravado)</dd>
    <dt>ISV ({{ $venta->tasa_isv }} %)</dt><dd>@lempiras($venta->isv)</dd>
    <dt class="totales__total">Total</dt><dd class="totales__total">@lempiras($venta->total)</dd>
    @if ($venta->forma_pago === 'contado')
        <dt>Efectivo recibido</dt><dd>@lempiras($venta->efectivo_recibido)</dd>
        <dt>Cambio</dt><dd>@lempiras($venta->cambio)</dd>
    @else
        <dt>Pagado</dt><dd>@lempiras($venta->pagado)</dd>
        <dt>Pendiente</dt><dd>@lempiras($venta->pendiente())</dd>
    @endif
</dl>
