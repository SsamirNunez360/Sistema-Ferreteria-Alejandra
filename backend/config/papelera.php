<?php

/*
| Tipos de registro que aparecen en la papelera.
| Cada módulo agrega aquí sus modelos con borrado lógico.
|   'tipo' => [modelo, campo que se muestra como título, nombre en plural]
*/

return [
    'usuarios' => [App\Models\User::class, 'username', 'Usuarios'],
    'categorias' => [App\Models\Categoria::class, 'nombre', 'Categorías'],
    'productos' => [App\Models\Producto::class, 'nombre', 'Productos'],
    'cotizaciones' => [App\Models\Cotizacion::class, 'numero', 'Cotizaciones'],
    'pedidos' => [App\Models\Pedido::class, 'numero', 'Pedidos en línea'],
    'clientes' => [App\Models\Cliente::class, 'nombre', 'Clientes'],
];
