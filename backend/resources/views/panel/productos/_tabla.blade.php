@php($admin = auth()->user()->tieneRol('admin'))
<div class="tabla-contenedor">
    <table class="tabla">
        <caption class="sr-only">Productos</caption>
        <thead>
            <tr>
                <th scope="col">Código</th>
                <th scope="col">Producto</th>
                <th scope="col">Categoría</th>
                <th scope="col">Precio</th>
                <th scope="col">Disponible</th>
                <th scope="col">Estado</th>
                <th scope="col"><span class="sr-only">Acciones</span></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($productos as $producto)
                <tr>
                    <td>{{ $producto->codigo }}</td>
                    <td>
                        <strong>{{ $producto->nombre }}</strong>
                        <br><span class="ayuda">{{ $producto->marca ?? 'Sin marca' }}@unless ($producto->publicado) · Oculto en la tienda @endunless</span>
                    </td>
                    <td>{{ $producto->categoria?->nombre }}</td>
                    <td class="precio">@lempiras($producto->precio)</td>
                    <td>@cantidad($producto->disponible()) {{ \App\Models\Producto::UNIDADES[$producto->unidad] }}</td>
                    <td>@include('panel.productos._existencia')</td>
                    <td>
                        <div class="tabla__acciones">
                            <a href="{{ route('panel.productos.show', $producto) }}" class="btn btn--borde btn--chico">Ver</a>
                            @if ($admin)
                                <a href="{{ route('panel.productos.edit', $producto) }}" class="btn btn--primario btn--chico">Editar</a>
                                @include('partials.eliminar', ['accion' => route('panel.productos.destroy', $producto), 'nombre' => $producto->nombre])
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
