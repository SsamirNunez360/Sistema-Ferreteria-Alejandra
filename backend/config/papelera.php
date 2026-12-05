<?php

/*
| Tipos de registro que aparecen en la papelera.
| Cada módulo agrega aquí sus modelos con borrado lógico.
|   'tipo' => [modelo, campo que se muestra como título, nombre en plural]
*/

return [
    'usuarios' => [App\Models\User::class, 'username', 'Usuarios'],
];
