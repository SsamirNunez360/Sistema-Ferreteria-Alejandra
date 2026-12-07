{{-- Etiqueta del estado de un pedido en línea. --}}
<span @class(['etiqueta',
    'etiqueta--aviso' => $pedido->estado === 'recibido',
    'etiqueta--info' => in_array($pedido->estado, ['confirmado', 'listo']),
    'etiqueta--exito' => $pedido->estado === 'entregado',
    'etiqueta--error' => $pedido->estado === 'cancelado',
])>{{ \App\Models\Pedido::ESTADOS[$pedido->estado] }}</span>
