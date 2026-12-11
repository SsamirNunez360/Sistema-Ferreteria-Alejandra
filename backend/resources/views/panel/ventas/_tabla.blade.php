@php($anuladas = $anuladas ?? false)
@if ($ventas->isEmpty())
    <p class="tarjeta">No se encontraron ventas.</p>
@else
    <p class="ayuda">{{ $ventas->total() }} {{ $ventas->total() === 1 ? 'venta' : 'ventas' }}</p>
    <div class="tabla-contenedor">
        <table class="tabla">
            <caption class="sr-only">Historial de ventas</caption>
            <thead><tr>
                <th scope="col">Venta</th>
                <th scope="col">{{ $anuladas ? 'Fecha de anulación' : 'Fecha' }}</th>
                <th scope="col">Cliente</th>
                <th scope="col">Pago</th>
                <th scope="col">{{ $anuladas ? 'Estado de pago al anular' : 'Estado' }}</th>
                <th scope="col" class="num">Total</th>
                @if ($anuladas)
                    <th scope="col">Anulada por</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                @endif
            </tr></thead>
            <tbody>
                @foreach ($ventas as $venta)
                    <tr>
                        <th scope="row">
                            @if ($anuladas)
                                {{ $venta->numero }}
                            @else
                                <a href="{{ route('panel.ventas.show', $venta) }}">{{ $venta->numero }}</a>
                            @endif
                        </th>
                        <td>{{ ($anuladas ? $venta->deleted_at : $venta->fecha)->format('d/m/Y H:i') }}</td>
                        <td>{{ $venta->nombreCliente() }}</td>
                        <td>{{ \App\Models\Venta::FORMAS_PAGO[$venta->forma_pago] }}</td>
                        <td>{{ \App\Models\Venta::ESTADOS[$venta->estado] }}</td>
                        <td class="num precio">@lempiras($venta->total)</td>
                        @if ($anuladas)
                            <td>{{ $venta->eliminador?->name ?? '—' }}</td>
                            <td>
                                <form method="POST" action="{{ route('panel.ventas.restaurar', $venta->id) }}"
                                      data-confirmar="¿Restaurar {{ $venta->numero }}? Se volverá a descontar su existencia y se repondrá el saldo pendiente, si corresponde.">
                                    @csrf
                                    <button type="submit" class="btn btn--primario btn--chico">Restaurar</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $ventas->links('partials.paginacion') }}
@endif
