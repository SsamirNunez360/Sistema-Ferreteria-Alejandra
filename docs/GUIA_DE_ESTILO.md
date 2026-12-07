# Guía de estilo

Estilo de ferretería en línea hondureña (como Larach o Herco): encabezado blanco con logo y buscador grande, franja azul con las categorías, acento amarillo y tarjetas blancas con foto. Los valores están en variables CSS (`public/css/base.css`) para cambiarlos por la marca de cada cliente.

| Variable | Color | Uso |
|---|---|---|
| `--marca` | `#123F8C` | Franja de categorías, botones principales, precios, pestaña activa |
| `--marca-oscura` | `#0D2F6B` | Hover de botones y de la franja |
| `--acento` | `#F5B800` | Botón "Buscar", llamadas a la acción, foco del teclado, categoría activa |
| `--acento-oscuro` | `#D9A200` | Hover del acento |
| `--acero` | `#0B1F3A` | Barra de contacto, pie, títulos y encabezados de tabla |
| `--acero-medio` | `#52606D` | Texto secundario |
| `--fondo` | `#F2F4F7` | Fondo de secciones y banda de título |
| `--exito` | `#1F7A4D` | "Disponible", venta pagada |
| `--aviso` | `#B7791F` | "Últimas unidades", crédito pendiente |
| `--error` | `#C53030` | "Agotado", errores |

- **Tipografía:** Barlow para el texto (400/500/600) y Barlow Condensed para títulos y precios (600/700), con aire de rótulo de ferretería. Sin mayúsculas sostenidas en etiquetas ni pestañas.
- **Bordes y superficies:** radio de 4 px, sin sombras ni degradados; tarjetas blancas con borde gris que se vuelve azul al pasar el cursor.
- **Encabezado:** barra de contacto (dirección, teléfono, acceso del personal), fila blanca con logo, buscador con selector de categoría y botón de WhatsApp, y franja azul con las categorías (en el celular se desliza de lado).
- **Portada:** banner azul noche liso con el lema y tres fotos de productos, categorías en mosaico con ícono y cantidad, pestañas subrayadas "Recién agregados / Precios bajos / Últimas unidades" y beneficios en cuatro columnas.
- **Precios:** siempre en lempiras, `L 1,250.00`, grandes en Barlow Condensed: es el elemento que más destaca.
- **Disponibilidad:** punto y texto verde "24 disponibles", ámbar "Últimas unidades: 4", rojo "Agotado"; se resalta en amarillo solo cuando cambia (respeta "reducir movimiento").
- **Fotos:** se muestran completas (sin recortar) sobre fondo blanco; las de demostración llevan crédito de autor y licencia.
- **Accesibilidad:** contraste AA, foco visible, textos alternativos en fotos, formularios con `label`, pestañas con teclado.
- **Celular primero:** el catálogo se usa sobre todo desde el teléfono.
