{{-- Etiqueta de disponibilidad (verde, ámbar o roja). Uso: @include('panel.productos._existencia', ['producto' => $p]) --}}
@php($estado = $producto->estadoExistencia())
<span @class(['etiqueta', 'etiqueta--exito' => $estado === 'disponible', 'etiqueta--aviso' => $estado === 'bajo', 'etiqueta--error' => $estado === 'agotado'])>
    {{ \App\Models\Producto::ESTADOS[$estado] }}
</span>
