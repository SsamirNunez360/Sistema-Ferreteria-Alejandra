{{-- Tabla del kárdex. Uso: @include('panel.inventario._tabla', ['movimientos' => ..., 'conProducto' => true]) --}}
@if ($movimientos->isEmpty())
    <div class="tarjeta vacio"><p>{{ ($filtrando ?? false) ? 'No hay movimientos con esos criterios.' : 'Todavía no hay movimientos.' }}</p></div>
@else
    <div class="tabla-contenedor">
        <table class="tabla">
            <caption class="sr-only">Kárdex de inventario</caption>
            <thead>
                <tr>
                    <th scope="col">Fecha</th>
                    @if ($conProducto) <th scope="col">Producto</th> @endif
                    <th scope="col">Movimiento</th>
                    <th scope="col">Cantidad</th>
                    <th scope="col">Antes</th>
                    <th scope="col">Después</th>
                    <th scope="col">Motivo</th>
                    <th scope="col">Usuario</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($movimientos as $movimiento)
                    <tr>
                        <td>{{ $movimiento->created_at->format('d/m/Y H:i') }}</td>
                        @if ($conProducto)
                            <td><a href="{{ route('panel.inventario.index', ['producto_id' => $movimiento->producto_id]) }}">{{ $movimiento->producto?->codigo }}</a> {{ $movimiento->producto?->nombre }}</td>
                        @endif
                        <td>{{ \App\Models\MovimientoInventario::TIPOS[$movimiento->tipo] ?? $movimiento->tipo }}</td>
                        <td @class(['precio', 'texto-exito' => $movimiento->cantidad > 0, 'texto-error' => $movimiento->cantidad < 0])>
                            {{ $movimiento->cantidad > 0 ? '+' : '' }}@cantidad($movimiento->cantidad)
                        </td>
                        <td>@cantidad($movimiento->existencia_anterior)</td>
                        <td><strong>@cantidad($movimiento->existencia_resultante)</strong></td>
                        <td>{{ $movimiento->motivo ?? '—' }}</td>
                        <td>{{ $movimiento->usuario?->name ?? 'Sistema' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
