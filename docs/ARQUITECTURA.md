# Arquitectura

## Tecnologías

| Capa | Tecnología |
|---|---|
| Aplicación | Laravel 13 (PHP 8.3+) con vistas **Blade** renderizadas en el servidor |
| Base de datos | MySQL / MariaDB (XAMPP en desarrollo) |
| API | REST con **Laravel Sanctum** (tokens Bearer, 2 h) |
| Tiempo real | La tienda y el POS consultan `GET /api/productos/{id}/disponible` con `fetch` (sondeo corto) para refrescar la existencia sin recargar |
| Estilos | CSS propio en `public/css`, sin herramientas de compilación |
| Pruebas de la API | Colección de Postman en `postman/` |

## Organización

```
backend/
├── app/Models/            ModelBase (auditoría + borrado lógico) y un modelo por tabla
├── app/Http/Controllers/
│   ├── Api/               API REST por módulo
│   └── Web/               Tienda pública, carrito y panel Blade (incluye el POS)
├── app/Http/Requests/     Validación por módulo (Store/Update + reglas compartidas)
├── app/Services/          Reglas de negocio con transacciones:
│                          Inventario (único que cambia existencia y escribe el kárdex),
│                          Ventas, Abonos, Pedidos, Cotizaciones
├── resources/views/
│   ├── tienda/            Tienda en línea y carrito
│   └── panel/             Panel administrativo y POS
└── routes/web.php, routes/api.php (+ routes/api/<modulo>.php)
docs/       Planteamiento, modelo de datos, arquitectura y guía de estilo
postman/    Colección de pruebas
```

## Reglas de código

- Ningún archivo pasa de 200 líneas.
- Listados con `?buscar=`, filtros, `?page=` y `?per_page=` (10 por defecto, 50 máximo); los filtros se conservan al paginar.
- Rutas de escritura con `auth` / `auth:sanctum`, roles y límite de solicitudes; el login y el envío de pedidos tienen límite de intentos.
- Errores en español: 401, 403, 404, 409 (registro en uso o existencia insuficiente), 422 (validación).
- Un commit por funcionalidad.
