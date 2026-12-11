const formularioVenta = document.querySelector('[data-venta]');
const datosVenta = document.getElementById('datos-venta');

if (formularioVenta && datosVenta) iniciarVenta(formularioVenta, JSON.parse(datosVenta.textContent));

function iniciarVenta(form, datos) {
    const productos = new Map(datos.productos.map(producto => [String(producto.id), producto]));
    const lineas = new Map();
    const tabla = form.querySelector('[data-lineas]');
    const buscador = form.querySelector('#buscar-producto');
    const estadoProducto = form.querySelector('[data-estado-producto]');
    const forma = form.querySelector('[data-forma-pago]');
    const efectivo = form.querySelector('[data-efectivo]');
    const descuento = form.querySelector('[data-descuento]');
    const cambio = form.querySelector('[data-cambio]');
    const moneda = new Intl.NumberFormat('es-HN', { style: 'currency', currency: 'HNL' });
    let siguiente = 0;

    function calcular() {
        let subtotal = 0;
        for (const linea of lineas.values()) {
            const centavos = Math.round(Number(linea.cantidad.value) * linea.producto.precio * 100);
            subtotal += centavos;
            linea.importe.textContent = moneda.format(centavos / 100);
        }
        const total = datos.totalOrigen === null
            ? (subtotal - Math.round(Number(descuento.value) * 100)) / 100
            : Number(datos.totalOrigen);
        const contado = forma.value === 'contado';
        efectivo.disabled = !contado;
        efectivo.required = contado;
        form.querySelector('[data-campo-efectivo]').hidden = !contado;
        form.querySelector('[data-cambio-etiqueta]').hidden = !contado;
        cambio.hidden = !contado;
        form.querySelector('[data-total]').textContent = moneda.format(total);
        cambio.textContent = efectivo.value && Number(efectivo.value) >= total
            ? moneda.format(Number(efectivo.value) - total) : '—';
    }

    function agregar(producto, valor = 1) {
        const existente = lineas.get(producto.id);
        if (existente) {
            existente.cantidad.value = Math.round((Number(existente.cantidad.value) + 1) * 100) / 100;
            estadoProducto.textContent = 'Se actualizó la cantidad de ' + producto.nombre + '.';
            calcular();
            return;
        }
        if (lineas.size >= 50) {
            estadoProducto.textContent = 'La venta admite hasta 50 productos.';
            return;
        }

        const fila = tabla.insertRow();
        fila.insertCell().textContent = producto.nombre + ' · Disponible: ' + producto.disponible;
        const indice = siguiente++;
        const celdaCantidad = fila.insertCell();
        const id = document.createElement('input');
        id.type = 'hidden';
        id.name = 'productos[' + indice + '][producto_id]';
        id.value = producto.id;
        const cantidad = document.createElement('input');
        cantidad.type = 'number';
        cantidad.className = 'lineas__cantidad';
        cantidad.name = 'productos[' + indice + '][cantidad]';
        cantidad.min = producto.fraccionable ? '0.01' : '1';
        cantidad.step = cantidad.min;
        cantidad.inputMode = producto.fraccionable ? 'decimal' : 'numeric';
        cantidad.required = true;
        cantidad.value = valor;
        cantidad.setAttribute('aria-label', 'Cantidad de ' + producto.nombre);
        celdaCantidad.append(id, cantidad);
        fila.insertCell().textContent = moneda.format(producto.precio);
        const importe = fila.insertCell();
        const quitar = document.createElement('button');
        quitar.type = 'button';
        quitar.className = 'btn btn--borde';
        quitar.textContent = 'Quitar';
        quitar.setAttribute('aria-label', 'Quitar ' + producto.nombre);
        quitar.addEventListener('click', () => {
            lineas.delete(producto.id);
            fila.remove();
            buscador.focus();
            estadoProducto.textContent = 'Se quitó ' + producto.nombre + '.';
            calcular();
        });
        fila.insertCell().append(quitar);
        lineas.set(producto.id, { producto, cantidad, importe });
        estadoProducto.textContent = 'Se agregó ' + producto.nombre + '.';
        calcular();
    }

    function agregarBusqueda() {
        const valor = buscador.value.trim().toLocaleLowerCase();
        const producto = datos.productos.find(p => [p.codigo, p.barras, p.nombre, p.codigo + ' · ' + p.nombre]
            .some(opcion => opcion && opcion.toLocaleLowerCase() === valor));
        if (!producto) {
            estadoProducto.textContent = 'Elija un producto de la lista o escriba su código completo.';
            buscador.focus();
            return;
        }
        agregar(producto);
        buscador.value = '';
        buscador.focus();
    }

    if (buscador) {
        for (const linea of Object.values(datos.lineas ?? {})) {
            const producto = productos.get(String(linea.producto_id));
            if (producto) agregar(producto, linea.cantidad);
        }
        form.querySelector('[data-agregar]').addEventListener('click', agregarBusqueda);
        buscador.addEventListener('keydown', evento => {
            if (evento.key !== 'Enter' || evento.isComposing) return;
            evento.preventDefault();
            agregarBusqueda();
        });
    }

    form.addEventListener('input', calcular);
    form.addEventListener('change', calcular);
    const cobrar = form.querySelector('[data-cobrar]');
    form.addEventListener('submit', evento => {
        if (buscador && !lineas.size) {
            evento.preventDefault();
            estadoProducto.textContent = 'Agregue al menos un producto a la venta.';
            buscador.focus();
            return;
        }
        cobrar.disabled = true;
        cobrar.textContent = 'Registrando…';
    });
    window.addEventListener('pageshow', () => {
        cobrar.disabled = false;
        cobrar.textContent = 'Registrar venta';
    });
    calcular();
}
