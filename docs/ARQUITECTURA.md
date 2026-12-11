# Arquitectura

## Tecnologías

| Capa | Tecnología |
|---|---|
| Aplicación | Laravel 13 (PHP 8.4.1+ según las dependencias bloqueadas) con vistas **Blade** renderizadas en el servidor |
| Base de datos | MySQL / MariaDB (XAMPP en desarrollo) |
| API | REST con **Laravel Sanctum** (tokens Bearer, 2 h) |
| Tiempo real | La ficha del producto y el POS consultan `GET /api/productos/{id}/disponible` y el catálogo `GET /api/tienda/disponibilidad?ids=…` con `fetch` cada 15 s (sondeo corto, pausado si la pestaña no está a la vista) para refrescar la existencia sin recargar |
| Estilos | CSS propio en `public/css`, sin herramientas de compilación |
| Pruebas de la API | [Colección de Postman](../postman/ferreteria-alejandra.postman_collection.json) |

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

## Tienda pública

| Ruta | Qué muestra |
|---|---|
| `GET /` | Portada: buscador con categoría, categorías con ícono, productos recién agregados y beneficios |
| `GET /productos` | Catálogo con `?buscar=`, `?categoria=<slug>`, `?disponibles=1` y `?orden=nombre\|precio\|-precio\|nuevos`; 12 por página |
| `GET /productos/{slug}` | Ficha: precio, disponibilidad en tiempo real, descripción, WhatsApp y productos de la misma categoría |
| `GET /api/productos/{id}/disponible` | Público, sin token: `disponible`, `estado`, `etiqueta`, `precio` y hora de la consulta |
| `GET /api/tienda/disponibilidad?ids=1,2,3` | Lo mismo para hasta 48 productos en una sola petición |

**Fotos de los productos de demostración:** son ilustrativas, de Wikimedia Commons con licencias libres (CC0, dominio público, CC BY y CC BY-SA). Están en `backend/database/seeders/fotos/` y sus autores y licencias en `config/fotos_demo.php`; el seeder las copia al disco `public` (requiere `php artisan storage:link`) y la ficha y `GET /creditos` dan el crédito que piden las licencias. `php artisan tienda:fotos-demo` las vuelve a descargar si faltan. Una foto subida desde el panel reemplaza a la de demostración y deja de mostrar el crédito.

Solo se muestran productos publicados de categorías visibles; las rutas públicas de la API no exponen la existencia total, lo apartado ni la auditoría, y tienen su propio límite (120 peticiones por minuto por IP).

## Reglas de código

- Ningún archivo pasa de 200 líneas.
- Listados con `?buscar=`, filtros, `?page=` y `?per_page=` (10 por defecto, 50 máximo); los filtros se conservan al paginar.
- Rutas de escritura con `auth` / `auth:sanctum`, roles y límite de solicitudes; el login y el envío de pedidos tienen límite de intentos.
- Errores en español: 401, 403, 404, 409 (registro en uso o existencia insuficiente), 422 (validación).
- Un commit por funcionalidad.
