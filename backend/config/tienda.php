<?php

/*
| Datos del negocio. Todo se configura en el .env para instalar el mismo
| sistema en otra ferretería o agroservicio sin tocar el código.
*/

return [
    'nombre' => env('TIENDA_NOMBRE', 'Ferretería Alejandra'),
    'lema' => env('TIENDA_LEMA', 'Todo para su obra, su casa y el campo'),
    'telefono' => env('TIENDA_TELEFONO') ?: '+504 8961-8149',
    // Solo dígitos con código de país, por ejemplo 50499999999.
    'whatsapp' => env('TIENDA_WHATSAPP'),
    'direccion' => env('TIENDA_DIRECCION', 'Barrio la estación, Orocuina, Choluteca'),
    'horario' => env('TIENDA_HORARIO'),
    'facebook' => env('TIENDA_FACEBOOK'),

    // Impuesto Sobre Ventas (%). Los precios de los productos ya lo incluyen;
    // cotizaciones y ventas lo desglosan (importe gravado + ISV = total).
    'isv' => (float) env('TIENDA_ISV', 15),

    // Horas que un pedido en línea "recibido" aparta la existencia sin que nadie lo confirme.
    // Pasado ese plazo se cancela solo y la existencia vuelve a estar disponible.
    'pedido_reserva_horas' => (int) env('TIENDA_PEDIDO_HORAS', 48),

    // Menú del panel: nombre de ruta => texto y roles que lo ven.
    // Cada módulo se agrega aquí en su commit.
    'modulos' => [
        'panel.inicio' => ['texto' => 'Inicio', 'roles' => ['admin', 'vendedor']],
        'panel.productos.index' => ['texto' => 'Productos e inventario', 'roles' => ['admin', 'vendedor']],
        'panel.cotizaciones.index' => ['texto' => 'Cotizaciones', 'roles' => ['admin', 'vendedor']],
        'panel.pedidos.index' => ['texto' => 'Pedidos en línea', 'roles' => ['admin', 'vendedor']],
        'panel.clientes.index' => ['texto' => 'Clientes y crédito', 'roles' => ['admin', 'vendedor']],
        'panel.ventas.index' => ['texto' => 'Ventas (POS)', 'roles' => ['admin', 'vendedor']],
        'panel.usuarios.index' => ['texto' => 'Personal', 'roles' => ['admin']],
    ],

    'pendientes' => [],

    'roles' => [
        'admin' => 'Administrador',
        'vendedor' => 'Vendedor',
    ],
];
