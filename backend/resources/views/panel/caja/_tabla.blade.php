@if ($cortes->isEmpty())
    <p class="tarjeta">No se encontraron cortes de caja.</p>
@else
    <p class="ayuda">{{ $cortes->total() }} {{ $cortes->total() === 1 ? 'corte' : 'cortes' }}</p>
    <div class="tabla-contenedor">
        <table class="tabla">
            <caption class="sr-only">Historial de cortes de caja</caption>
            <thead><tr>
                <th scope="col">Fecha</th>
                <th scope="col">Vendedor</th>
                <th scope="col" class="num">Esperado</th>
                <th scope="col" class="num">Contado</th>
                <th scope="col" class="num">Diferencia</th>
                <th scope="col">Resultado</th>
            </tr></thead>
            <tbody>
                @foreach ($cortes as $corte)
                    <tr>
                        <th scope="row"><a href="{{ route('panel.cortes-caja.show', $corte) }}">{{ $corte->fecha->format('d/m/Y') }}</a></th>
                        <td>{{ $corte->creador?->name ?? '—' }}</td>
                        <td class="num">@lempiras($corte->efectivo_esperado)</td>
                        <td class="num">@lempiras($corte->efectivo_contado)</td>
                        <td class="num">@lempiras($corte->diferencia)</td>
                        <td>{{ \App\Models\CorteCaja::RESULTADOS[$corte->resultado] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $cortes->links('partials.paginacion') }}
@endif
