# Sistema web de Ferretería Alejandra

Tienda en línea con **inventario en tiempo real** y **punto de venta (POS)** para **Ferretería Alejandra** (Orocuina, Choluteca).
Proyecto final de Programación Web (ISC-305), UNAH Campus Choluteca.

- **Tienda en línea pública:** productos con foto, precio y cantidad disponible en ese momento; búsqueda, filtros, carrito y pedido para retirar en la tienda.
- **Panel administrativo:** 5 módulos — productos e inventario (entradas, ajustes y kárdex), cotizaciones, pedidos en línea, clientes y crédito, y ventas (POS).
- **Un solo inventario:** cada cobro actualiza la disponibilidad compartida. La tienda consulta los cambios cada 15 segundos mientras la pestaña está activa.
- **API REST** con Sanctum y una [colección de Postman](postman/ferreteria-alejandra.postman_collection.json) para los cinco módulos, la tienda pública y el núcleo administrativo.

Documentación en [`docs/`](docs/): [planteamiento](docs/PLANTEAMIENTO.md), [modelo de datos](docs/MODELO_DE_DATOS.md), [arquitectura](docs/ARQUITECTURA.md) y [guía de estilo](docs/GUIA_DE_ESTILO.md).

## Instalación local

Necesita PHP 8.4.1 o superior dentro de la rama 8.x, Composer 2 y MySQL o MariaDB con la extensión PHP `pdo_mysql`. Las pruebas usan `pdo_sqlite`. La tienda y el panel cargan sus estilos y scripts desde `backend/public/`.

1. Clone el repositorio, entre en `backend/` y prepare la aplicación.

   ```bash
   git clone https://github.com/SsamirNunez360/Sistema-Ferreteria-Alejandra.git
   cd Sistema-Ferreteria-Alejandra/backend
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

   Si ya tiene un `.env`, utilice ese archivo y su clave existente.

2. Inicie MySQL o MariaDB. Si usa XAMPP, puede crear la base en phpMyAdmin. Cree una base vacía llamada `ferreteria_alejandra` con cotejamiento `utf8mb4_unicode_ci` y configure la conexión en `.env`.

   ```ini
   APP_URL=http://127.0.0.1:8000
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=ferreteria_alejandra
   DB_USERNAME=su_usuario_local
   DB_PASSWORD=su_contraseña_local
   ```

   Para una demostración con **SQLite**, cree `backend/database/database.sqlite` con `touch database/database.sqlite` desde `backend/`. En `.env` use `DB_CONNECTION=sqlite` y configure `DB_DATABASE` con la ruta absoluta al archivo.

3. Configure `SEED_PASSWORD` en `.env` y prepare la base local de demostración.

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   php artisan serve
   ```

   Los seeders cargan productos, fotos, clientes, cotizaciones, pedidos y cuentas de demostración. Use `--seed` para inicializar una base de demostración vacía. En una base existente, `php artisan migrate` aplica las migraciones pendientes.

4. Abra [la tienda](http://127.0.0.1:8000) o [el inicio de sesión del personal](http://127.0.0.1:8000/login). Use `admin` o `vendedor` con la contraseña que configuró en `SEED_PASSWORD`. En `TIENDA_*` puede configurar los datos y el horario del negocio.

## Probar la API

1. Importe [la colección de Ferretería Alejandra](postman/ferreteria-alejandra.postman_collection.json). Configure `base_url`, `login` y `password` en su copia local de Postman.
2. Envíe **Autenticación → Iniciar sesión**. La colección guarda el token de Sanctum para las rutas protegidas. Las consultas y el envío de pedidos de **Tienda pública** funcionan sin token.
3. Use los listados para obtener identificadores como `producto_id` y `cliente_id`, o créelos con las solicitudes de ejemplo. Varias solicitudes de creación guardan el identificador devuelto de forma automática. Elija las solicitudes según el flujo que quiera probar. Por ejemplo, cancelar un pedido y cobrarlo son caminos alternativos. Use una base de pruebas para los cobros, ajustes y cierres.
4. Envíe **Cerrar sesión** para revocar el token actual. Mantenga las credenciales y los tokens en su copia local.

### Pruebas automatizadas

Desde `backend/`, ejecute la suite usando SQLite en memoria.

```bash
DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL= php artisan test
```

La suite usa una base temporal para verificar la portada, los cobros, el manejo de existencias, el crédito, las anulaciones y el corte de caja.
