# Planteamiento — Sistema web de Ferretería Alejandra

**Proyecto final de Programación Web (ISC-305)** · UNAH Campus Choluteca · Entrega: 11 de diciembre de 2026

## 1. El negocio y el problema

**Ferretería Alejandra** es un comercio de **Orocuina, Choluteca**, que vende herramientas, materiales de construcción, artículos eléctricos y de plomería, e insumos para el campo. Atiende a productores, constructores y hogares del casco urbano y de las aldeas.

Hoy:

- Para saber si hay un producto y cuánto cuesta, el cliente debe **llegar a la tienda o llamar**. A veces viaja desde una aldea y el artículo está agotado.
- La existencia, los precios, las cotizaciones y las ventas al crédito se llevan **de forma manual**: no se sabe a tiempo qué se está acabando, por qué cambió la existencia ni cuánto debe cada cliente.

## 2. La solución

Un **sitio web con dos partes que comparten un solo inventario**:

1. **Tienda en línea** (sin crear cuenta): productos con foto, precio y **cantidad disponible en ese momento**; búsqueda, filtros, **carrito** y envío del pedido solo con nombre y teléfono, para retirarlo y pagarlo en la tienda; botón de **WhatsApp**.
2. **Panel administrativo** (con inicio de sesión): **punto de venta (POS)** para el mostrador, control de inventario con kárdex, cotizaciones, pedidos y clientes con crédito.

**Inventario en tiempo real:** cada venta, pedido, cancelación, entrada o ajuste cambia la existencia disponible en el mismo momento. Las operaciones se hacen en transacciones con bloqueo de registros, así dos compras simultáneas no venden la misma unidad. La ficha del producto y el carrito consultan la disponibilidad sin recargar la página.

## 3. Por qué es vendible

El nombre del negocio, el logo, el teléfono, el WhatsApp, la dirección y el horario se configuran en el `.env`. El mismo sistema puede ofrecerse a **otras ferreterías y agroservicios de la zona sur**:

| Modelo | Incluye |
|---|---|
| Licencia + instalación | El sistema en el servidor del cliente, datos iniciales cargados y capacitación |
| Suscripción mensual | Alojamiento, dominio, copias de seguridad y soporte |

Mercado futuro: clínicas privadas, clínicas odontológicas y laboratorios de la zona (otra versión del producto).

## 4. Los 5 módulos

| # | Módulo | Qué administra | Búsqueda y filtros |
|---|---|---|---|
| 1 | **Productos e inventario** | Producto (código, código de barras, nombre, marca, categoría, foto, unidad, precio, existencia, reservada, mínima, publicado) + entradas, ajustes y kárdex | Código, código de barras, nombre o marca · categoría, existencia; kárdex por tipo y fechas |
| 2 | **Cotizaciones** | Presupuestos: cliente, productos, descuento, total, vigencia, estado; se imprimen y se convierten en venta | Número o cliente · estado, rango de fechas |
| 3 | **Pedidos en línea** | Compras desde la tienda: cliente, teléfono, productos, total, estado; reservan existencia | Número, nombre o teléfono · estado, rango de fechas |
| 4 | **Clientes y crédito** | Nombre, identidad o RTN, teléfono, dirección, límite de crédito, saldo, abonos, estado de cuenta | Nombre o identidad · al día o con saldo, activo |
| 5 | **Ventas (POS)** | Cobro en mostrador: vendedor, cliente, productos, contado o crédito, efectivo y cambio, comprobante, corte de caja | Número o cliente · forma de pago, estado, vendedor, fechas |

El login no cuenta como módulo. Las **categorías** son una lista de apoyo dentro de Productos, no un módulo. Cada módulo tiene crear, mostrar, actualizar y eliminar (borrado lógico con papelera), búsqueda, paginación del servidor y filtros, en el panel Blade y en la API.

## 5. Flujo de un pedido en línea

```mermaid
stateDiagram-v2
    [*] --> recibido: el cliente envía su carrito (reserva existencia)
    recibido --> confirmado: la ferretería lo revisa
    confirmado --> listo: productos separados
    listo --> entregado: el cliente retira y paga
    entregado --> [*]: se convierte en venta (descuenta existencia)
    recibido --> cancelado: libera la reserva
    confirmado --> cancelado
    listo --> cancelado
```

## 6. Flujo de una cotización

```mermaid
stateDiagram-v2
    [*] --> vigente: se crea e imprime (no toca existencia)
    vigente --> aceptada: el cliente acepta y se convierte en venta
    vigente --> vencida: pasan los días de vigencia
    vigente --> anulada
```

## 7. Usuarios

| Rol | Qué hace |
|---|---|
| Visitante / cliente | Consulta la tienda, arma su carrito, envía su pedido, escribe por WhatsApp |
| Vendedor | Cobra en el POS, atiende pedidos, hace cotizaciones, registra abonos, consulta productos y clientes |
| Administrador | Todo lo anterior, más productos, entradas y ajustes de inventario, clientes, usuarios, corte de caja de todos y papelera |

## 8. Alcance y exclusiones

- **Incluye:** tienda en línea con existencia en tiempo real, carrito y pedidos; POS con cobro al contado (cambio) o crédito, comprobante imprimible y corte de caja diario; inventario con entradas, ajustes y kárdex; cotizaciones; abonos y estado de cuenta; auditoría de responsables; papelera; API REST con Sanctum y colección de Postman.
- **No incluye:** facturas fiscales autorizadas por el SAR, pagos en línea, envíos a domicilio, varias sucursales ni app móvil nativa (el sitio se adapta al celular).
- **Mejoras futuras:** proveedores y compras, reportes en PDF o Excel, versión para clínicas y laboratorios.

## 9. Datos

Mientras se recopilan los datos reales de la ferretería, el sistema usa **datos de ejemplo** marcados con `es_demo = true`. No se inventan datos atribuidos al negocio.
