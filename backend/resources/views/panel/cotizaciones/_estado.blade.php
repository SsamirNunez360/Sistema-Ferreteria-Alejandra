{{-- Etiqueta del estado de una cotización. --}}
<span @class(['etiqueta',
    'etiqueta--exito' => $cotizacion->estado === 'aceptada',
    'etiqueta--aviso' => $cotizacion->estado === 'vencida',
    'etiqueta--error' => $cotizacion->estado === 'anulada',
    'etiqueta--info' => $cotizacion->estado === 'vigente',
])>{{ \App\Models\Cotizacion::ESTADOS[$cotizacion->estado] }}</span>
