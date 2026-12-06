// Existencia en tiempo real de la tienda pública. Sin dependencias.
// - La ficha ([data-ficha]) consulta GET /api/productos/{id}/disponible.
// - Las tarjetas del catálogo se consultan juntas con GET /api/tienda/disponibilidad?ids=1,2,3.
// Se repite cada 15 s y se pausa cuando la pestaña no está a la vista.

// Pestañas de la portada (teclado: flechas izquierda y derecha).
document.querySelectorAll('[data-pestanas]').forEach((grupo) => {
  const pestanas = [...grupo.querySelectorAll('[role="tab"]')];
  const activar = (pestana) => {
    pestanas.forEach((p) => {
      const activa = p === pestana;
      p.setAttribute('aria-selected', String(activa));
      p.tabIndex = activa ? 0 : -1;
      document.getElementById(p.getAttribute('aria-controls')).hidden = !activa;
    });
    pestana.focus();
  };
  pestanas.forEach((p, i) => {
    p.addEventListener('click', () => activar(p));
    p.addEventListener('keydown', (e) => {
      const paso = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
      if (paso) activar(pestanas[(i + paso + pestanas.length) % pestanas.length]);
    });
  });
});

(() => {
  const INTERVALO = 15000;
  const elementos = [...document.querySelectorAll('[data-disponibilidad]')];
  if (!elementos.length) return;

  const enFicha = (el) => el.closest('[data-ficha]') !== null;
  const ficha = elementos.find(enFicha);
  const tarjetas = elementos.filter((el) => !enFicha(el));
  const idsTarjetas = [...new Set(tarjetas.map((el) => el.dataset.disponibilidad))].slice(0, 48);

  const numero = new Intl.NumberFormat('es-HN', { maximumFractionDigits: 2 });
  const lempiras = new Intl.NumberFormat('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const hora = new Intl.DateTimeFormat('es-HN', { hour: 'numeric', minute: '2-digit', second: '2-digit' });

  const pedir = async (url) => {
    const respuesta = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
    if (!respuesta.ok) throw new Error(String(respuesta.status));
    return (await respuesta.json()).data;
  };

  // Pinta un producto en todos los lugares donde aparece; resalta si cambió.
  const pintar = (dato) => {
    document.querySelectorAll(`[data-disponibilidad="${dato.id}"]`).forEach((el) => {
      const anterior = el.dataset.valor; // el servidor lo deja en la vista; sirve para resaltar cambios
      const actual = `${dato.estado}|${dato.disponible}`;

      el.className = `disponibilidad disponibilidad--${dato.estado}`;
      const cantidad = numero.format(dato.disponible);
      el.querySelector('[data-texto]').textContent = {
        disponible: `${cantidad} ${dato.disponible === 1 ? "disponible" : "disponibles"}`,
        bajo: `Últimas unidades: ${cantidad}`,
      }[dato.estado] ?? 'Agotado';

      if (anterior !== actual) {
        el.classList.add('disponibilidad--cambio');
        setTimeout(() => el.classList.remove('disponibilidad--cambio'), 1600);
      }
      el.dataset.valor = actual;
    });
  };

  const actualizar = async () => {
    try {
      if (ficha) {
        const dato = await pedir(`/api/productos/${ficha.dataset.disponibilidad}/disponible`);
        pintar(dato);
        const precio = document.querySelector('[data-precio]');
        if (precio) precio.textContent = `L ${lempiras.format(dato.precio)}`;
        const aviso = document.querySelector('[data-actualizado]');
        if (aviso) aviso.textContent = `Existencia en tienda a las ${hora.format(new Date(dato.consultado))} (se actualiza sola)`;
      }
      if (idsTarjetas.length) {
        (await pedir(`/api/tienda/disponibilidad?ids=${idsTarjetas.join(',')}`)).forEach(pintar);
      }
    } catch (error) {
      // Sin conexión o límite de peticiones: se conserva lo último mostrado y se reintenta en el próximo ciclo.
    }
  };

  let temporizador = null;
  const iniciar = () => { if (!temporizador) temporizador = setInterval(actualizar, INTERVALO); };
  const detener = () => { clearInterval(temporizador); temporizador = null; };

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) { detener(); } else { actualizar(); iniciar(); }
  });
  iniciar();
})();
