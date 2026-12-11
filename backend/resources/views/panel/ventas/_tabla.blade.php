@if ($ventas->isEmpty())
    <p class="tarjeta">No se encontraron ventas.</p>
@else
    <p class="ayuda">{{ $ventas->total() }} {{ $ventas->total() === 1 ? 'venta' : 'ventas' }}</p>
    <div class="tabla-contenedor">
        <table class="tabla">
            <caption class="sr-only">Historial de ventas</caption>
            <thead><tr>
                <th scope="col">Venta</th>
                <th scope="col">Fecha</th>
                <th scope="col">Cliente</th>
                <th scope="col">Pago</th>
                <th scope="col">Estado</th>
                <th scope="col" class="num">Total</th>
            </tr></thead>
            <tbody>
                @foreach ($ventas as $venta)
                    <tr>
                        <th scope="row"><a href="{{ route('panel.ventas.show', $venta) }}">{{ $venta->numero }}</a></th>
                        <td>{{ $venta->fecha->format('d/m/Y H:i') }}</td>
                        <td>{{ $venta->nombreCliente() }}</td>
                        <td>{{ \App\Models\Venta::FORMAS_PAGO[$venta->forma_pago] }}</td>
                        <td>{{ \App\Models\Venta::ESTADOS[$venta->estado] }}</td>
                        <td class="num precio">@lempiras($venta->total)</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $ventas->links('partials.paginacion') }}
@endif
