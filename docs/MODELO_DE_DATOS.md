# Modelo de datos — Ferretería Alejandra

## 1. Reglas

| Regla | Cómo se cumple |
|---|---|
| **Sin migraciones incrementales** | Cada tabla se crea completa en su migración `create_<tabla>_table`. Si hace falta otra columna se modifica la migración original y la base local se reconstruye con `php artisan migrate:fresh --seed`. Nunca en producción. |
| **Fechas** | Todas las tablas llevan `timestamps()`, incluidas las de detalle. |
| **Borrado lógico** | Las tablas principales llevan `softDeletes()` y su modelo hereda de `ModelBase`. Lo eliminado va a la papelera y se puede restaurar. En ventas y cotizaciones, eliminar significa **anular**. |
| **Responsables** | `created_by`, `updated_by` y `deleted_by` (FK a `users`) los llena `ModelBase` con el usuario autenticado. No están en `$fillable`. |
| **Historial** | `bitacoras` guarda cada acción con valores antes y después; `movimientos_inventario` (kárdex) guarda cada cambio de existencia. |
| **Dinero y cantidades** | `decimal(10,2)`. Las cantidades admiten decimales (metros, libras, galones). |
| **ISV** | Los precios de los productos **incluyen** el ISV (tasa general 15 %, `TIENDA_ISV`). Cotizaciones y ventas guardan el desglose: `importe_gravado = total / (1 + tasa)` e `isv = total − importe_gravado`, con la `tasa_isv` del momento. |
| **Inventario en tiempo real** | Toda operación que toca existencia corre en `DB::transaction` con `lockForUpdate` sobre los productos (y el cliente si hay crédito), y la clase `Services/Inventario` es la única que cambia `existencia` y `existencia_reservada`, escribiendo el kárdex. |

**Sin borrado lógico:** `bitacoras`, `personal_access_tokens`, `movimientos_inventario` (el kárdex no se edita: un error se corrige con un ajuste) y las tablas de detalle, que dependen de su registro padre.

## 2. Diagrama

```mermaid
erDiagram
    roles ||--o{ users : tiene
    categorias ||--o{ productos : clasifica
    productos ||--o{ movimientos_inventario : "kárdex"
    cotizaciones ||--|{ cotizacion_detalles : contiene
    pedidos ||--|{ pedido_detalles : contiene
    ventas ||--|{ venta_detalles : contiene
    clientes |o--o{ cotizaciones : solicita
    clientes |o--o{ pedidos : hace
    clientes |o--o{ ventas : compra
    ventas ||--o{ abonos : recibe
    users ||--o{ cortes_caja : cierra
    cotizaciones |o--o| ventas : "se convierte en"
    pedidos |o--o| ventas : "se convierte en"
```

Diagramas en `docs/diagramas/`:

- [Modelo entidad-relación (notación de Peter Chen)](diagramas/modelo-chen.drawio): entidades, atributos y relaciones con su cardinalidad. Se abre en draw.io (app.diagrams.net).
- [Diagrama EER de MySQL Workbench](diagramas/modelo-workbench.png): todas las tablas con sus columnas, tipos y llaves foráneas. El modelo editable está en [`ferreteria_alejandra.mwb`](diagramas/ferreteria_alejandra.mwb) y se generó del script [`ferreteria_alejandra.sql`](diagramas/ferreteria_alejandra.sql) (File → Import → Reverse Engineer MySQL Create Script).

Las relaciones de origen van en un solo sentido: la venta guarda de qué pedido o cotización viene (`pedido_id`, `cotizacion_id`, únicos), así no hay referencias circulares.

## 3. Tablas

### Núcleo
- **`roles`**: `nombre` único (`admin`, `vendedor`), `descripcion`.
- **`users`**: `role_id`, `name`, `username` único, `email` único, `password` (hash), `activo`, softDeletes. Login por usuario o correo.
- **`bitacoras`**: `user_id`, `accion`, `modelo`, `modelo_id`, `descripcion`, `antes`, `despues` (json), `ip`.

### Módulo 1 · Productos e inventario
**`productos`**: `categoria_id`, `codigo` string(20) único ("TOR-001"), `codigo_barras` string(20) nullable único, `nombre` string(120), `slug` único (URL `/productos/{slug}`), `marca` nullable, `descripcion` nullable, `unidad` enum (`unidad`, `metro`, `libra`, `galon`, `bolsa`, `caja`, `rollo`, `par`), `precio`, `existencia`, `existencia_reservada` (def. 0), `existencia_minima`, `foto` nullable, `publicado`, `es_demo`.

- **Disponible** = `existencia − existencia_reservada`. Es lo que muestra la tienda y lo que se puede vender o pedir.
- **Estado calculado:** agotado (disponible ≤ 0), bajo (≤ mínima) o disponible.
- `existencia` y `existencia_reservada` **no** se editan en el formulario: solo cambian por movimientos.
- No se envía a la papelera si tiene existencia reservada por pedidos abiertos (409).

**`categorias`** (lista de apoyo, no es módulo): `nombre` único, `slug` único, `orden`, `visible`, `es_demo`, auditoría y softDeletes. Se administra desde Productos; no se envía a la papelera si tiene productos (409).

**`movimientos_inventario`** (kárdex): `producto_id`, `tipo` enum, `cantidad` (positiva entra, negativa sale), `existencia_anterior`, `existencia_resultante`, `motivo` nullable, `origen_type` + `origen_id` (venta o ajuste, nullable), `created_by`, timestamps.

| Tipo | Lo genera | Cantidad |
|---|---|---|
| `entrada` | Entrada de mercadería (Productos) | + |
| `ajuste` | Daño, pérdida o conteo físico, con motivo obligatorio (Productos, solo admin) | + o − |
| `venta` | Venta guardada (POS, pedido entregado o cotización aceptada) | − |
| `anulacion_venta` | Venta enviada a la papelera | + |

La reserva de pedidos no cambia `existencia`, solo `existencia_reservada`, por eso no va al kárdex.

### Módulo 2 · Cotizaciones
**`cotizaciones`**: `numero` único ("C-000123"), `fecha`, `cliente_id` nullable, `cliente_nombre` (si no está registrado), `vigencia_dias` (def. 15), `vence_el` (date), `subtotal`, `descuento`, `tasa_isv`, `importe_gravado`, `isv`, `total`, `estado` enum (`vigente`, `aceptada`, `vencida`, `anulada`), `notas`, `es_demo`. La venta que la acepta se guarda en `ventas.cotizacion_id`.
**`cotizacion_detalles`**: `cotizacion_id`, `producto_id`, `cantidad`, `precio_unitario`, `subtotal`.

- No toca la existencia. Solo se edita mientras está `vigente`.
- Pasa a `vencida` al consultarla después de `vence_el` (sin tareas programadas).
- **Aceptar** crea la venta con los precios cotizados, verificando la existencia disponible de ese momento.
- Eliminar = anular (no se permite si ya está aceptada).

### Módulo 3 · Pedidos en línea
**`pedidos`**: `numero` único ("P-000123"), `cliente_nombre`, `cliente_telefono` (8 dígitos), `cliente_id` nullable, `notas`, `estado` enum (`recibido`, `confirmado`, `listo`, `entregado`, `cancelado`), `total`, `es_demo`, `created_by` **nullable** (nulo cuando lo crea un visitante). La venta de la entrega se guarda en `ventas.pedido_id`.
**`pedido_detalles`**: `pedido_id`, `producto_id`, `cantidad`, `precio_unitario`, `subtotal`.

- El visitante arma su pedido en un carrito (sesión, sin cuenta) y lo envía con nombre y teléfono; lo consulta después con número y teléfono.
- **Al recibirse** valida el disponible y suma a `existencia_reservada`, bloqueando los productos para que dos clientes no aparten la misma última unidad.
- Si nadie lo confirma en `TIENDA_PEDIDO_HORAS` (48 h por defecto) se cancela solo al consultar los pedidos y libera la reserva (sin tareas programadas).
- Flujo en el panel: `recibido → confirmado → listo`; cualquiera de ellos puede cancelarse. `entregado` lo asigna Ventas.
- **Al cancelarse** (o enviarse a la papelera) libera la reserva.
- **Al entregarse** libera la reserva y crea la venta, que descuenta la existencia.
- La tienda limita los pedidos por teléfono e IP (rate limiter) para que nadie aparte todo el inventario.

### Módulo 4 · Clientes y crédito
**`clientes`**: `nombre`, `identidad` string(14) nullable único (DNI 13 o RTN 14), `telefono`, `direccion` (aldea o barrio), `limite_credito` (0 = solo contado), `saldo` (suma de lo pendiente), `activo`, `es_demo`.
**`abonos`**: `venta_id`, `monto`, `fecha`, `nota`, `created_by`, timestamps. Se registran desde la ficha del cliente o de la venta.

- **Estado de cuenta:** ventas al crédito y abonos aplicados al saldo.
- Un abono no supera lo pendiente; al completarse, la venta pasa a `pagada`.
- Desde la ficha del cliente, un abono a la cuenta se aplica primero a la venta más antigua: un mismo pago puede saldar varias ventas (un registro en `abonos` por cada una).
- El límite de crédito solo lo asigna el administrador; el vendedor registra clientes y abonos.
- Estado de cuenta en PDF para entregar o enviar al cliente.
- No se envía a la papelera si tiene saldo pendiente (409).

### Módulo 5 · Ventas (POS)
**`ventas`**: `numero` único ("V-000123"), `fecha`, `cliente_id` nullable (nulo = consumidor final, solo contado), `forma_pago` enum (`contado`, `credito`), `subtotal`, `descuento`, `tasa_isv`, `importe_gravado`, `isv`, `total`, `efectivo_recibido` nullable, `cambio` nullable, `pagado`, `estado` enum (`pagada`, `pendiente`), `pedido_id` nullable único, `cotizacion_id` nullable único, `es_demo`. El vendedor es `created_by`.
**`venta_detalles`**: `venta_id`, `producto_id`, `cantidad`, `precio_unitario`, `subtotal`.

1. Cada producto debe tener **disponible** suficiente.
2. Contado: `efectivo_recibido ≥ total`, `cambio = efectivo − total`.
3. Crédito: requiere cliente activo y `saldo + total ≤ limite_credito`.
4. Al guardar: baja la existencia (kárdex `venta`) y, si es crédito, sube el saldo.
5. **Anular (administrador):** devuelve la existencia (`anulacion_venta`) y retira del saldo lo pendiente. Los abonos, el pedido o la cotización quedan asociados a la misma venta. Al restaurarla, se vuelve a descontar la existencia disponible y se repone el saldo pendiente si el límite de crédito lo permite.
6. **Comprobante** imprimible (no fiscal) y **corte de caja**: totales del día por vendedor y forma de pago y abonos recibidos.

**`cortes_caja`** (cierre del vendedor al final del turno): `fecha`, `efectivo_esperado` (ventas al contado + abonos en efectivo del turno), `efectivo_contado` (lo que cuenta el vendedor), `diferencia` (contado − esperado), `resultado` enum (`cuadrado`, `faltante`, `sobrante`), `nota`, `created_by` (vendedor), timestamps, softDeletes.

- El esperado suma las ventas al contado vigentes y los abonos recibidos por el vendedor. Las ventas al crédito se muestran en el resumen, fuera del cálculo de efectivo.
- Cada vendedor registra un corte propio por día. El primer corte cuenta desde el inicio de ese día. Los movimientos posteriores a cada cierre se acumulan para el próximo corte, aunque se hayan registrado en la misma fecha.
- La nota es obligatoria si hay faltante o sobrante. El corte conserva los importes del momento del cierre.
- El vendedor consulta sus cortes. Administración puede consultar el historial de todos los vendedores.

## 4. Configuración del negocio (vendible)

En `.env`, sin tocar código: `TIENDA_NOMBRE`, `TIENDA_LEMA`, `TIENDA_TELEFONO`, `TIENDA_WHATSAPP`, `TIENDA_DIRECCION`, `TIENDA_HORARIO`, `TIENDA_FACEBOOK`. El logo se reemplaza en `public/img/logo.webp`.
