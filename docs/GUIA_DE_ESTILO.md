# Guía de estilo

Estilo de ferretería en línea hondureña (como Larach o Herco): encabezado blanco con logo y buscador grande, franja azul con las categorías, acento amarillo y tarjetas blancas con foto. Los valores están en variables CSS (`public/css/base.css`) para cambiarlos por la marca de cada cliente.

| Variable | Color | Uso |
|---|---|---|
| `--marca` | `#1452A8` | Franja de categorías, botones principales, precios, pestaña activa |
| `--marca-oscura` | `#0E3D80` | Hover de botones y de la franja |
| `--acento` | `#FFC107` | Botón "Buscar", llamadas a la acción, foco del teclado, categoría activa |
| `--acento-oscuro` | `#E0A800` | Hover del acento |
| `--acero` | `#0B2545` | Barra de contacto, pie, títulos y encabezados de tabla |
| `--acero-medio` | `#52606D` | Texto secundario |
| `--fondo` | `#F3F5F9` | Fondo de secciones y banda de título |
| `--exito` | `#2F855A` | "Disponible", venta pagada |
| `--aviso` | `#B7791F` | "Últimas unidades", crédito pendiente |
| `--error` | `#C53030` | "Agotado", errores |

- **Tipografía:** Inter (Google Fonts), 400/600/700; títulos en 800.
- **Bordes:** radio de 10 px; tarjetas blancas con borde gris que se vuelve azul al pasar el cursor.
- **Encabezado:** barra de contacto (dirección, teléfono, acceso del personal), fila blanca con logo, buscador con selector de categoría y botón de WhatsApp, y franja azul con las categorías (en el celular se desliza de lado).
- **Portada:** banner con el lema y tres fotos de productos, categorías en círculo, pestañas "Recién agregados / Precios bajos / Últimas unidades" y beneficios con ícono.
- **Precios:** siempre en lempiras, `L 1,250.00`, en azul y negrita.
- **Disponibilidad:** píldora verde "24 disponibles", ámbar "Últimas unidades: 4", roja "Agotado"; se resalta en amarillo cuando cambia.
- **Fotos:** se muestran completas (sin recortar) sobre fondo blanco; las de demostración llevan crédito de autor y licencia.
- **Accesibilidad:** contraste AA, foco visible, textos alternativos en fotos, formularios con `label`, pestañas con teclado.
- **Celular primero:** el catálogo se usa sobre todo desde el teléfono.
