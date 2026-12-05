@extends('layouts.panel')

@section('titulo', $producto->nombre)

@section('panel')
    @php($admin = auth()->user()->tieneRol('admin'))
    @php($unidad = \App\Models\Producto::UNIDADES[$producto->unidad])
    <div class="cabecera">
        <div>
            <h2>{{ $producto->nombre }}</h2>
            <span class="ayuda">{{ $producto->codigo }} · {{ $producto->categoria?->nombre }}</span>
        </div>
        <div class="cabecera__acciones">
            <a href="{{ route('panel.productos.index') }}" class="btn btn--borde">← Volver</a>
            @if ($admin)
                <a href="{{ route('panel.inventario.create', ['producto_id' => $producto->id]) }}" class="btn btn--borde">+ Entrada</a>
                <a href="{{ route('panel.inventario.create', ['producto_id' => $producto->id, 'tipo' => 'ajuste']) }}" class="btn btn--borde">Ajuste</a>
                <a href="{{ route('panel.productos.edit', $producto) }}" class="btn btn--primario">Editar</a>
                @include('partials.eliminar', ['accion' => route('panel.productos.destroy', $producto), 'nombre' => $producto->nombre, 'clase' => ''])
            @endif
        </div>
    </div>

    <div class="tarjeta">
        @if ($producto->foto)
            <img class="miniatura" src="{{ $producto->fotoUrl() }}" alt="{{ $producto->nombre }}">
        @endif
        <dl class="datos">
            <dt>Precio</dt><dd class="precio">@lempiras($producto->precio) por {{ mb_strtolower($unidad) }}</dd>
            <dt>Existencia</dt><dd>@cantidad($producto->existencia) {{ $unidad }}</dd>
            <dt>Apartado por pedidos</dt><dd>@cantidad($producto->existencia_reservada)</dd>
            <dt>Disponible</dt><dd>@cantidad($producto->disponible()) @include('panel.productos._existencia')</dd>
            <dt>Existencia mínima</dt><dd>@cantidad($producto->existencia_minima)</dd>
            <dt>Marca</dt><dd>{{ $producto->marca ?? 'Sin indicar' }}</dd>
            <dt>Código de barras</dt><dd>{{ $producto->codigo_barras ?? 'Sin indicar' }}</dd>
            <dt>En la tienda</dt><dd>{{ $producto->publicado ? 'Publicado' : 'Oculto' }}</dd>
            <dt>Descripción</dt><dd>{!! nl2br(e($producto->descripcion ?? 'Sin descripción')) !!}</dd>
        </dl>

        <p class="auditoria">
            Registrado por {{ $producto->creador?->name ?? '—' }} el {{ $producto->created_at?->format('d/m/Y H:i') }}
            @if ($producto->updated_by)
                · Última edición por {{ $producto->editor?->name }} el {{ $producto->updated_at?->format('d/m/Y H:i') }}
            @endif
        </p>
    </div>

    <div class="cabecera" style="margin-top: 2rem">
        <h3>Últimos movimientos</h3>
        <a href="{{ route('panel.inventario.index', ['producto_id' => $producto->id]) }}" class="btn btn--borde btn--chico">Ver kárdex completo</a>
    </div>
    @include('panel.inventario._tabla', ['movimientos' => $movimientos, 'conProducto' => false])
@endsection
