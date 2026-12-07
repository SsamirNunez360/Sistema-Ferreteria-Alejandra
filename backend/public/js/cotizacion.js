// Formulario de cotización: buscar productos, agregar líneas y ver los totales al momento.
// Es solo una ayuda visual: el servidor vuelve a calcular precios y totales al guardar.
(() => {
  const formulario = document.querySelector('[data-cotizacion]');
  if (!formulario) return;

  const { productos, lineas: iniciales, isv } = JSON.parse(document.getElementById('catalogo-cotizacion').textContent);
  const porId = new Map(productos.map((p) => [String(p.id), p]));
  const porTexto = new Map(productos.map((p) => [`${p.codigo} · ${p.nombre}`, p]));

  const cuerpo = formulario.querySelector('[data-lineas]');
  const vacio = formulario.querySelector('[data-vacio]');
  const buscador = formulario.querySelector('[data-buscador]');
  const descuento = formulario.querySelector('[data-descuento]');
  const lempiras = (n) => `L ${n.toLocaleString('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  const numero = (n) => n.toLocaleString('es-HN', { maximumFractionDigits: 2 });
  let indice = 0;

  const recalcular = () => {
    let subtotal = 0;
    cuerpo.querySelectorAll('tr').forEach((fila) => {
      const p = porId.get(fila.dataset.producto);
      const cantidad = parseFloat(fila.querySelector('[data-cantidad]').value) || 0;
      const total = Math.round(cantidad * p.precio * 100) / 100;
      fila.querySelector('[data-linea-subtotal]').textContent = lempiras(total);
      fila.classList.toggle('lineas__fila--sin-existencia', cantidad > p.disponible);
      subtotal += total;
    });
    const rebaja = Math.min(parseFloat(descuento.value) || 0, subtotal);
    formulario.querySelector('[data-subtotal]').textContent = lempiras(subtotal);
    formulario.querySelector('[data-total-descuento]').textContent = `− ${lempiras(rebaja)}`;
    const total = Math.round((subtotal - rebaja) * 100) / 100;
    const gravado = Math.round((total / (1 + isv / 100)) * 100) / 100; // precios con ISV incluido
    formulario.querySelector('[data-gravado]').textContent = lempiras(gravado);
    formulario.querySelector('[data-isv]').textContent = lempiras(total - gravado);
    formulario.querySelector('[data-total]').textContent = lempiras(total);
    vacio.hidden = cuerpo.children.length > 0;
  };

  const agregar = (p, cantidad = 1) => {
    // Si ya está en la cotización, solo suma la cantidad.
    const existente = cuerpo.querySelector(`tr[data-producto="${p.id}"]`);
    if (existente) {
      const campo = existente.querySelector('[data-cantidad]');
      campo.value = (parseFloat(campo.value) || 0) + cantidad;
      campo.focus();
      recalcular();
      return;
    }

    const i = indice++;
    const fila = document.createElement('tr');
    fila.dataset.producto = p.id;
    fila.innerHTML = `
      <td><strong></strong><br><span class="ayuda"></span>
        <input type="hidden" name="productos[${i}][producto_id]" value="${p.id}"></td>
      <td class="lineas__disponible"></td>
      <td class="precio">${lempiras(p.precio)}</td>
      <td><input type="number" name="productos[${i}][cantidad]" min="0.01" step="0.01" inputmode="decimal" required
                 class="lineas__cantidad" data-cantidad aria-label="Cantidad"></td>
      <td class="precio" data-linea-subtotal></td>
      <td><button type="button" class="btn btn--borde btn--chico" data-quitar>Quitar</button></td>`;
    fila.querySelector('strong').textContent = p.nombre;
    fila.querySelector('.ayuda').textContent = `${p.codigo} · por ${p.unidad.toLowerCase()}`;
    fila.querySelector('.lineas__disponible').textContent = `${numero(p.disponible)} ${p.unidad.toLowerCase()}`;
    fila.querySelector('[data-quitar]').setAttribute('aria-label', `Quitar ${p.nombre}`);
    fila.querySelector('[data-cantidad]').value = cantidad;
    cuerpo.appendChild(fila);
    recalcular();
  };

  buscador.addEventListener('change', () => {
    const p = porTexto.get(buscador.value);
    if (!p) return;
    agregar(p);
    buscador.value = '';
    cuerpo.querySelector(`tr[data-producto="${p.id}"] [data-cantidad]`).select();
  });
  // Enter en el buscador no envía el formulario.
  buscador.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });

  cuerpo.addEventListener('input', recalcular);
  cuerpo.addEventListener('click', (e) => {
    if (!e.target.matches('[data-quitar]')) return;
    e.target.closest('tr').remove();
    recalcular();
    buscador.focus();
  });
  descuento.addEventListener('input', recalcular);

  iniciales.forEach((l) => { const p = porId.get(String(l.producto_id)); if (p) agregar(p, parseFloat(l.cantidad) || 1); });
  recalcular();
})();
