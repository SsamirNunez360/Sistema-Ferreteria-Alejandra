{{-- Productos de un pedido (confirmación y consulta pública). --}}
<table class="pedido-lineas">
    <caption class="sr-only">Productos del pedido {{ $pedido->numero }}</caption>
    <thead>
        <tr><th scope="col">Producto</th><th scope="col" class="num">Cantidad</th><th scope="col" class="num">Subtotal</th></tr>
    </thead>
    <tbody>
        @foreach ($pedido->detalles as $detalle)
            <tr>
                <td>{{ $detalle->producto?->nombre }}<small>@lempiras($detalle->precio_unitario) c/u</small></td>
                <td class="num">@cantidad($detalle->cantidad)</td>
                <td class="num">@lempiras($detalle->subtotal)</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr><th scope="row" colspan="2" class="num">Total (ISV incluido)</th><td class="num">@lempiras($pedido->total)</td></tr>
    </tfoot>
</table>
